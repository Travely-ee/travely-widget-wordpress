<?php

/**
 * Open Graph tags for shared tour links.
 *
 * @link       https://travely-solutions.eu
 * @since      1.2.0
 *
 * @package    Travely_Widget
 * @subpackage Travely_Widget/public
 */

/**
 * Describes the hotel opened in the results widget with Open Graph tags.
 *
 * Facebook and messengers do not run JavaScript and never look inside the
 * booking iframe, so a shared tour link only shows what WordPress renders.
 * A short ?t card or the legacy ?path route identifies the hotel.
 * For a best tour the Travely API
 * is asked which hotel the best tour is about now. The hotel's public
 * description is read from the Travely API as well.
 *
 * When our tags are printed, Open Graph tags printed by other wp_head
 * callbacks are removed (see finish_head() for the one case where this is
 * incomplete). Pages without our tags, including tour pages whose preview
 * could not be built, are left untouched.
 *
 * @since      1.2.0
 * @package    Travely_Widget
 * @subpackage Travely_Widget/public
 * @author     Travely Solutions OÜ <info@travely.ee>
 */
class Travely_Widget_Open_Graph {

    /**
     * Transient prefix. Bump the version segment when the structure of a
     * cached entry (hotel preview or best tour) changes: entries under the old
     * prefix are then ignored and expire on their own.
     */
    const CACHE_PREFIX = 'travely_widget_og_v1_';

    /**
     * Site-wide transient, set for FAILURE_TTL when a Travely API request
     * (hotel description or best tour) gets no HTTP response (DNS, connection,
     * TLS or timeout). It is not cleared when the API recovers, and HTTP error
     * statuses never set it.
     */
    const API_DOWN_KEY = self::CACHE_PREFIX . 'api_down';

    /**
     * Site-wide transient counting API lookups in the current minute.
     */
    const BUDGET_KEY = self::CACHE_PREFIX . 'budget';

    /**
     * Uncached hotel and best tour lookups allowed per minute for the whole
     * site.
     *
     * The ids come from the visitor's URL, so this bounds the outgoing
     * requests a crawl of random ids can cause.
     */
    const LOOKUPS_PER_MINUTE = 30;

    /**
     * How long a result worth retrying soon is cached, in seconds: the
     * site-wide API_DOWN_KEY flag, a returned hotel or best tour that cannot
     * be described, and a preview whose image the media server did not
     * confirm. Other failed lookups are not cached at all, see lookup().
     */
    const FAILURE_TTL = 600;

    /**
     * How long the hotel of a best tour is cached, in seconds. An agency can
     * change the hotel of its best tour at any time.
     */
    const BEST_TTL = 3600;

    /**
     * Timeout of each Travely API request, in seconds.
     */
    const API_TIMEOUT = 3;

    /**
     * Timeout of each image check, in seconds.
     */
    const IMAGE_TIMEOUT = 2;

    /**
     * Bytes downloaded from the start of an image file to read its pixel size.
     */
    const IMAGE_PROBE_BYTES = 65536;

    /**
     * Largest og:image Facebook accepts, in bytes. Facebook says "8 MB"; the
     * decimal reading is the safe one.
     */
    const MAX_IMAGE_BYTES = 8000000;

    /**
     * Maximum length of the description, in characters.
     */
    const EXCERPT_LENGTH = 160;

    /**
     * Comment printed before our tags. Output before it belongs to other
     * wp_head callbacks.
     */
    const MARKER = '<!-- Travely Widget: Open Graph -->';

    /**
     * Name PHP gives to our output buffer, see ob_get_status().
     */
    const BUFFER_NAME = 'Travely_Widget_Open_Graph::filter_buffer';

    /**
     * Tags prepared for the current request.
     *
     * @since    1.2.0
     * @access   private
     * @var      array    $tags    Open Graph property => content.
     */
    private $tags = array();

    /**
     * Level of our output buffer while finish_head() may still close it; 0
     * before buffering starts and after finish_head() has run.
     *
     * @since    1.2.0
     * @access   private
     * @var      int    $buffer_level
     */
    private $buffer_level = 0;

    /**
     * Whether our tags have been printed.
     *
     * @since    1.2.0
     * @access   private
     * @var      bool    $tags_printed
     */
    private $tags_printed = false;

    /**
     * Whether the current request has already been handled.
     *
     * Some themes call wp_head more than once.
     *
     * @since    1.2.0
     * @access   private
     * @var      bool    $started
     */
    private $started = false;

    /**
     * Prepare the tags and start filtering the wp_head output.
     *
     * Runs before the other wp_head callbacks (registered at PHP_INT_MIN).
     * When no tags are prepared, nothing is buffered and the page renders as
     * before.
     *
     * @since 1.2.0
     */
    public function start_head() {
        if ( $this->started ) {
            return;
        }

        $this->started = true;
        $this->tags    = $this->prepare_tags();

        if ( empty( $this->tags ) ) {
            return;
        }

        if ( ob_start( array( $this, 'filter_buffer' ) ) ) {
            $this->buffer_level = ob_get_level();
        } else {
            self::log( 'could not start an output buffer; Open Graph tags of other plugins stay on the page' );
        }
    }

    /**
     * Print our tags and release the wp_head output.
     *
     * Runs after the other wp_head callbacks (registered at PHP_INT_MAX). Our
     * buffer is closed only when it is still on top (same level and handler
     * name); closing anything else would end another callback's buffer. Two
     * cases are left as they are:
     * - another callback opened a buffer on top of ours: ours stays open and
     *   is filtered when PHP flushes it at the end of the page;
     * - another callback already closed ours: output up to then was filtered,
     *   but Open Graph tags printed after that are not removed.
     *
     * @since 1.2.0
     */
    public function finish_head() {
        if ( empty( $this->tags ) ) {
            return;
        }

        echo $this->render_tags( $this->tags ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

        $this->tags         = array();
        $this->tags_printed = true;

        if ( 0 === $this->buffer_level ) {
            return;
        }

        $status = ob_get_status();

        if ( ob_get_level() === $this->buffer_level && isset( $status['name'] ) && self::BUFFER_NAME === $status['name'] ) {
            ob_end_flush();
        } else {
            self::log(
                sprintf(
                    'another wp_head callback changed the output buffers (level %d, expected %d, top handler %s); our buffer was not closed here',
                    ob_get_level(),
                    $this->buffer_level,
                    isset( $status['name'] ) ? $status['name'] : 'none'
                )
            );
        }

        $this->buffer_level = 0;
    }

    /**
     * Output buffer callback: remove Open Graph tags printed before ours.
     *
     * Everything before the marker comes from other wp_head callbacks. The
     * buffer may be flushed early or released late by another plugin, so each
     * chunk is filtered on its own: chunks flushed before our tags are
     * stripped, later chunks pass through unchanged.
     *
     * @since 1.2.0
     * @param string $buffer Buffered output.
     * @return string
     */
    public function filter_buffer( $buffer ) {
        $buffer   = (string) $buffer;
        $position = strpos( $buffer, self::MARKER );

        if ( false !== $position ) {
            return self::strip_og_tags( substr( $buffer, 0, $position ) ) . substr( $buffer, $position );
        }

        return $this->tags_printed ? $buffer : self::strip_og_tags( $buffer );
    }

    /**
     * Build the tags for the current request.
     *
     * Reasons for printing nothing are logged only for tour links, so
     * ordinary pages stay quiet.
     *
     * @since 1.2.0
     * @return array Open Graph property => content, empty when nothing should be printed.
     */
    private function prepare_tags() {
        if ( ! isset( $_GET['path'] ) && ! isset( $_GET['t'] ) ) {
            return array();
        }

        $target = self::parse_query( self::get_query_string() );

        if ( null === $target ) {
            return array();
        }

        if ( ! get_option( 'travely_widget_open_graph', true ) ) {
            self::log( 'disabled in Settings -> Travely Widget' );

            return array();
        }

        $post            = get_queried_object();
        $widget_language = null;

        if ( is_singular() && $post instanceof WP_Post ) {
            $widget_language = self::find_results_widget_language( $post->post_content );
        }

        // Sites that render the results widget from a theme template can
        // enable the tags with this filter. The widget's language attribute
        // is not visible then, so the language is resolved as for "auto".
        $enabled = (bool) apply_filters(
            'travely_widget_enable_open_graph',
            null !== $widget_language,
            $post
        );

        if ( ! $enabled ) {
            self::log( 'the page content has no results widget; use the travely_widget_enable_open_graph filter if the theme renders it' );

            return array();
        }

        $language = Travely_Widget_Language::resolve_language(
            array( 'language' => null === $widget_language ? 'auto' : $widget_language )
        );
        $best_id  = 'best' === $target['type'] ? $target['id'] : 0;
        $hotel_id = 0 !== $best_id ? $this->get_best_hotel_id( $best_id ) : $target['id'];

        if ( 0 === $hotel_id ) {
            return array();
        }

        $preview = $this->get_preview( $hotel_id, $language );

        if ( empty( $preview ) ) {
            return array();
        }

        $tags = array(
            'og:type'         => 'website',
            'og:site_name'    => get_bloginfo( 'name' ),
            'og:url'          => self::get_current_url(),
            'og:title'        => $preview['title'],
            'og:description'  => $preview['description'],
            'og:image'        => $preview['image'],
            'og:image:width'  => $preview['image_width'],
            'og:image:height' => $preview['image_height'],
        );

        $tags = apply_filters(
            'travely_widget_open_graph_tags',
            $tags,
            $preview['hotel'],
            $hotel_id,
            $language,
            $best_id
        );

        return is_array( $tags ) ? $tags : array();
    }

    /**
     * PHP collapses repeated keys in $_GET. Use the original query when available.
     *
     * @return string
     */
    private static function get_query_string() {
        if ( isset( $_SERVER['QUERY_STRING'] ) && is_string( $_SERVER['QUERY_STRING'] ) && '' !== $_SERVER['QUERY_STRING'] ) {
            return wp_unslash( $_SERVER['QUERY_STRING'] );
        }

        $params = array();
        foreach ( array( 'path', 'booking', 'bKey', 'searchKey', 't' ) as $key ) {
            if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ) {
                $params[ $key ] = wp_unslash( $_GET[ $key ] );
            }
        }
        return http_build_query( $params, '', '&' );
    }

    /**
     * Match the widget loader's URLSearchParams rules. The first path wins,
     * a complete checkout takes precedence over a card, and t must be unique.
     *
     * @param string $query Unslashed query string without the leading question mark.
     * @return array|null Preview type and ID, or null for a non-card route.
     */
    public static function parse_query( $query ) {
        $params = array();
        foreach ( explode( '&', $query ) as $pair ) {
            $parts = explode( '=', $pair, 2 );
            $key   = urldecode( $parts[0] );
            if ( 'path' === $key ) {
                return self::parse_path( urldecode( $parts[1] ?? '' ) );
            }
            if ( 't' === $key && isset( $params['t'] ) ) {
                // A later path can still override the invalid token.
                $params['t'] = '';
            } elseif ( ! isset( $params[ $key ] ) && in_array( $key, array( 'booking', 'bKey', 'searchKey', 't' ), true ) ) {
                $params[ $key ] = urldecode( $parts[1] ?? '' );
            }
        }

        if ( 'true' === ( $params['booking'] ?? '' ) && isset( $params['bKey'] ) && '' !== ( $params['searchKey'] ?? '' ) ) {
            return null;
        }
        $id = self::short_link_hotel_id( $params['t'] ?? '' );
        return $id ? array( 'type' => 'hotel', 'id' => $id ) : null;
    }

    /**
     * Get the site origin (scheme, host and port) from home_url().
     *
     * The host is not read from the request headers, so a forged Host header
     * cannot change it.
     *
     * @since 1.2.0
     * @return string Origin, or an empty string when home_url() has no host.
     */
    private static function get_site_origin() {
        $home = wp_parse_url( home_url() );

        if ( ! is_array( $home ) || empty( $home['host'] ) ) {
            return '';
        }

        $origin = ( empty( $home['scheme'] ) ? 'https' : $home['scheme'] ) . '://' . $home['host'];

        if ( ! empty( $home['port'] ) ) {
            $origin .= ':' . absint( $home['port'] );
        }

        return $origin;
    }

    /**
     * Shorten what a cache entry depends on to a part of its transient name.
     *
     * @since 1.2.0
     * @param string $value For example the API origin and the API key.
     * @return string Eight hex characters.
     */
    private static function cache_scope( $value ) {
        return substr( md5( (string) $value ), 0, 8 );
    }

    /**
     * Get the Travely API origin, without a trailing slash.
     *
     * @since 1.2.0
     * @return string
     */
    private static function get_api_origin() {
        return untrailingslashit( (string) apply_filters( 'travely_widget_api_origin', 'https://travely.ee' ) );
    }

    /**
     * Build og:url: the site origin, then the request path and query as the
     * visitor sent them.
     *
     * Keep ?t or ?path so Facebook uses the shared tour URL instead of the
     * canonical results page without the tour. If the request URI is unavailable,
     * use the page permalink and query string.
     *
     * @since 1.2.0
     * @return string
     */
    private static function get_current_url() {
        $origin      = self::get_site_origin();
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

        if ( '' !== $origin && is_string( $request_uri ) && '/' === substr( $request_uri, 0, 1 ) ) {
            return $origin . $request_uri;
        }

        $post      = get_queried_object();
        $permalink = $post instanceof WP_Post ? get_permalink( $post ) : '';
        $query     = isset( $_SERVER['QUERY_STRING'] ) ? wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

        if ( ! is_string( $permalink ) || '' === $permalink || ! is_string( $query ) || '' === $query ) {
            return '';
        }

        return $permalink . ( false === strpos( $permalink, '?' ) ? '?' : '&' ) . $query;
    }

    /**
     * Find the hotel a best tour is about; the answer is cached for BEST_TTL.
     *
     * @since 1.2.0
     * @param int $best_id Travely best tour id.
     * @return int Hotel id, or 0 when it is not known (see lookup()).
     */
    private function get_best_hotel_id( $best_id ) {
        $api_key = trim( (string) get_option( 'travely_widget_key', '' ) );

        // Checked before lookup() so that a site without a key does not spend
        // the lookup budget on requests it never makes.
        if ( '' === $api_key ) {
            self::log( sprintf( 'best tour %d: no API key in Settings -> Travely Widget; best tours need it', $best_id ) );

            return 0;
        }

        // The same best tour id can mean another best tour on another Travely
        // environment or under another agency key, so the entry is tied to
        // both: switching either never reuses an answer about another one.
        $scope = self::cache_scope( self::get_api_origin() . '|' . $api_key );
        $best  = $this->lookup(
            self::CACHE_PREFIX . 'best_' . $scope . '_' . $best_id,
            sprintf( 'best tour %d', $best_id ),
            function () use ( $best_id, $api_key ) {
                return $this->fetch_best( $best_id, $api_key );
            }
        );

        return empty( $best ) ? 0 : (int) $best['hotel_id'];
    }

    /**
     * Get the hotel preview from the cache or the Travely API.
     *
     * @since 1.2.0
     * @param int    $hotel_id Travely hotel id.
     * @param string $language Travely language code.
     * @return array Preview, empty when the hotel cannot be described.
     */
    private function get_preview( $hotel_id, $language ) {
        // Hotel ids are per Travely environment, so the entry is tied to the
        // API origin, like the best tour entries.
        return $this->lookup(
            self::CACHE_PREFIX . self::cache_scope( self::get_api_origin() ) . '_' . $hotel_id . '_' . $language,
            sprintf( 'hotel %d (%s)', $hotel_id, $language ),
            function () use ( $hotel_id, $language ) {
                return $this->fetch_preview( $hotel_id, $language );
            }
        );
    }

    /**
     * Run a Travely API lookup through the cache.
     *
     * The ids come from the visitor's URL, so only what the API returned is
     * stored per id; entries are bounded by the hotel catalog times the four
     * languages, plus the agency's own best tours:
     * - a successful result is kept for the 'ttl' it carries;
     * - a failure with scope 'entry' (a returned hotel or best tour that
     *   cannot be described) is kept for FAILURE_TTL;
     * - a failure with scope 'request' (404, 422, any other HTTP status, an
     *   unexpected body) is not stored; the next request asks again.
     * A failure with scope 'site' (no HTTP response) sets API_DOWN_KEY, which
     * stops all uncached lookups on the site for FAILURE_TTL, so an outage
     * costs about one timeout per FAILURE_TTL rather than one per id; cached
     * results keep working. Uncached lookups are limited to LOOKUPS_PER_MINUTE
     * for the whole site. Each one can hold up wp_head for API_TIMEOUT, plus
     * two IMAGE_TIMEOUTs for a hotel preview; a best tour link with nothing
     * cached runs two lookups in a row (the best tour, then its hotel).
     *
     * @since 1.2.0
     * @param string   $key     Transient name.
     * @param string   $subject What is looked up, for the debug log.
     * @param callable $fetch   Returns a result with 'ok' => true and 'ttl', or a failure from failure().
     * @return array The result, or an empty array.
     */
    private function lookup( $key, $subject, $fetch ) {
        $cached = get_transient( $key );

        if ( is_array( $cached ) ) {
            if ( empty( $cached['ok'] ) ) {
                self::log( $subject . ', cached failure: ' . ( isset( $cached['reason'] ) ? $cached['reason'] : 'unknown' ) );

                return array();
            }

            return $cached;
        }

        $api_down = get_transient( self::API_DOWN_KEY );

        if ( false !== $api_down ) {
            self::log( $subject . ' skipped, the Travely API did not answer recently: ' . $api_down );

            return array();
        }

        if ( ! self::take_lookup_budget() ) {
            self::log( sprintf( '%s skipped, %d lookups were already made in this minute', $subject, self::LOOKUPS_PER_MINUTE ) );

            return array();
        }

        $result = $fetch();

        if ( empty( $result['ok'] ) ) {
            self::log( $subject . ': ' . $result['reason'] );

            if ( 'site' === $result['scope'] ) {
                set_transient( self::API_DOWN_KEY, $result['reason'], self::FAILURE_TTL );
            } elseif ( 'entry' === $result['scope'] ) {
                set_transient( $key, array( 'ok' => false, 'reason' => $result['reason'] ), self::FAILURE_TTL );
            }

            return array();
        }

        set_transient( $key, $result, $result['ttl'] );

        return $result;
    }

    /**
     * GET a Travely API endpoint and unwrap its data envelope.
     *
     * @since 1.2.0
     * @param string $path    Path after the API origin.
     * @param array  $headers Request headers besides Accept.
     * @param array  $notes   HTTP status => explanation added to the failure reason.
     * @return array 'ok' => true with 'url' and 'data', or a failure from failure().
     */
    private static function api_get( $path, $headers, $notes ) {
        $url      = self::get_api_origin() . $path;
        $response = wp_remote_get(
            $url,
            array(
                'timeout' => self::API_TIMEOUT,
                'headers' => array_merge( array( 'Accept' => 'application/json' ), $headers ),
            )
        );

        if ( is_wp_error( $response ) ) {
            // No HTTP response (DNS, connection, TLS or timeout) says the API
            // is unreachable rather than anything about this id, so it is
            // remembered once for the whole site. Unknown ids get a fast error
            // status (404 for a hotel, 422 for a best tour) and cannot set it;
            // only a timeout on a real one could.
            return self::failure( sprintf( 'GET %s failed: %s', $url, $response->get_error_message() ), 'site' );
        }

        $status = (int) wp_remote_retrieve_response_code( $response );

        if ( 200 !== $status ) {
            // The error body names the exact cause, for example a 401 tells
            // an unknown key from a domain missing from the key's list.
            return self::failure(
                sprintf( 'GET %s returned HTTP %d', $url, $status )
                    . ( isset( $notes[ $status ] ) ? ', ' . $notes[ $status ] : '' )
                    . ': ' . self::snippet( wp_remote_retrieve_body( $response ) ),
                'request'
            );
        }

        $raw  = wp_remote_retrieve_body( $response );
        $body = json_decode( $raw, true );

        if ( ! is_array( $body ) || ! isset( $body['data'] ) || ! is_array( $body['data'] ) ) {
            // For example a proxy or firewall page answered with 200.
            return self::failure(
                sprintf(
                    'GET %s returned an unexpected body (%s, %s): %s',
                    $url,
                    self::header_text( $response, 'content-type' ),
                    json_last_error_msg(),
                    self::snippet( $raw )
                ),
                'request'
            );
        }

        return array(
            'ok'   => true,
            'url'  => $url,
            'data' => $body['data'],
        );
    }

    /**
     * Ask the Travely API which hotel a best tour is about.
     *
     * Best tours belong to an agency, so the endpoint needs the agency API key
     * and checks the site domain (x-origin) against the domains allowed for
     * that key, as it does for the widget in the browser.
     *
     * @since 1.2.0
     * @param int    $best_id Travely best tour id.
     * @param string $api_key Agency API key from the plugin settings.
     * @return array 'ok' => true with 'ttl' and 'hotel_id', or a failure from failure().
     */
    private function fetch_best( $best_id, $api_key ) {
        $host     = (string) wp_parse_url( self::get_site_origin(), PHP_URL_HOST );
        $response = self::api_get(
            '/api/v1/tours/best/' . $best_id,
            array(
                'x-api-key' => $api_key,
                'x-origin'  => self::get_site_origin(),
            ),
            // The API answers 422 (STALE_SEARCH) for a best tour it does not
            // show; the booking application treats 404 and 422 alike.
            array(
                401 => sprintf( 'the API key is unknown or the site domain %s is not allowed for it', $host ),
                // Every best tour the API does not show is a 422, so a 404
                // means the request did not reach the best tour endpoint.
                404 => 'this API has no best tour endpoint; check travely_widget_api_origin',
                422 => 'the API does not show this best tour: unknown, hidden, expired, made under another API key, or its hotel is not published',
            )
        );

        if ( empty( $response['ok'] ) ) {
            return $response;
        }

        $params = isset( $response['data']['searchParams'] ) ? $response['data']['searchParams'] : null;

        if ( ! is_array( $params ) || ! isset( $params['hotelIds'] ) || ! is_array( $params['hotelIds'] ) ) {
            return self::failure(
                sprintf( 'GET %s returned a best tour without searchParams.hotelIds (keys: %s)', $response['url'], implode( ', ', array_keys( $response['data'] ) ) ),
                'request'
            );
        }

        $hotel_id = self::single_hotel_id( $params['hotelIds'] );

        // The API answers 422 for a best tour that is not about exactly one
        // hotel, so this only guards against a change in the API.
        if ( 0 === $hotel_id ) {
            return self::failure(
                sprintf( 'GET %s: the best tour is not about exactly one hotel (hotelIds %s)', $response['url'], wp_json_encode( $params['hotelIds'] ) ),
                'entry'
            );
        }

        return array(
            'ok'       => true,
            'ttl'      => self::BEST_TTL,
            'hotel_id' => $hotel_id,
        );
    }

    /**
     * Request the public hotel description and build the preview.
     *
     * The endpoint allows anonymous calls and hotel descriptions are not per
     * agency, so the agency API key is not sent. Anonymous callers get only
     * published hotels; the rest answer 404.
     *
     * @since 1.2.0
     * @param int    $hotel_id Travely hotel id.
     * @param string $language Travely language code.
     * @return array Preview with 'ok' => true and 'ttl', or a failure from failure().
     */
    private function fetch_preview( $hotel_id, $language ) {
        $response = self::api_get(
            '/api/v1/hotel-descriptions/hotel/' . $hotel_id,
            array( 'Content-Language' => $language ),
            // Not published: the description is not shown (no text, no main
            // photo or fewer than five photos), the country is hidden, or the
            // id has no description.
            array( 404 => 'the hotel is not published' )
        );

        if ( empty( $response['ok'] ) ) {
            return $response;
        }

        $data  = $response['data'];
        $hotel = array(
            'name'    => self::text_at( $data, array( 'hotel', 'name' ) ),
            'stars'   => self::text_at( $data, array( 'hotel', 'hotelStar', 'name' ) ),
            'region'  => self::text_at( $data, array( 'hotel', 'region', 'name' ) ),
            'country' => self::text_at( $data, array( 'hotel', 'country', 'name' ) ),
            'excerpt' => self::build_excerpt( self::text_at( $data, array( 'main', 'description' ) ), self::EXCERPT_LENGTH ),
        );
        $image = self::text_at( $data, array( 'hotel', 'preview', 'url' ) );

        if ( '' === $hotel['name'] || ! preg_match( '#^https?://#i', $image ) ) {
            return self::failure( sprintf( 'GET %s has no hotel name or main photo URL', $response['url'] ), 'entry' );
        }

        $picked = $this->pick_image( $image );

        if ( null === $picked ) {
            // The original was rejected (missing, not an image or too large).
            // A card with a broken image would be worse than the page's usual
            // preview, which stays because nothing is printed.
            return self::failure( sprintf( 'no usable image for main photo %s', $image ), 'entry' );
        }

        return array(
            'ok'           => true,
            // A preview whose image the media server did not confirm is
            // rebuilt soon.
            'ttl'          => $picked['degraded'] ? self::FAILURE_TTL : MONTH_IN_SECONDS,
            'hotel'        => $hotel,
            'title'        => self::build_title( $hotel ),
            'description'  => '' !== $hotel['excerpt'] ? $hotel['excerpt'] : self::build_place( $hotel ),
            'image'        => $picked['url'],
            'image_width'  => $picked['width'],
            'image_height' => $picked['height'],
        );
    }

    /**
     * Choose the image for the preview.
     *
     * The wide variant is close to the 1.91:1 format of Facebook link cards
     * and usually smaller than the original. Not every photo has one, and a
     * variant can even exceed MAX_IMAGE_BYTES when its original does not, so
     * the original is the next candidate when the variant is missing,
     * rejected or unreachable.
     *
     * Only a checked and accepted candidate is used, with one exception: when
     * the original is unreachable, it is used unchecked and without a size.
     * An original the server rejected is never used.
     *
     * @since 1.2.0
     * @param string $original_url URL of the main hotel photo.
     * @return array|null url, width, height (empty when unknown) and degraded
     *                    (true when any candidate was unreachable, so the
     *                    preview is cached only for FAILURE_TTL); null when
     *                    the original was rejected and no variant was accepted.
     */
    private function pick_image( $original_url ) {
        $degraded = false;

        // The original is always the last candidate, so $probe holds its
        // result after the loop.
        foreach ( array_filter( array( self::variant_url( $original_url ), $original_url ) ) as $url ) {
            $probe = $this->probe_image( $url );

            if ( 'ok' === $probe['state'] ) {
                if ( 0 === $probe['width'] || 0 === $probe['height'] ) {
                    self::log( sprintf( 'size of %s not found in its first %d bytes', $url, self::IMAGE_PROBE_BYTES ) );
                }

                return array(
                    'url'      => $url,
                    'width'    => $probe['width'] > 0 ? (string) $probe['width'] : '',
                    'height'   => $probe['height'] > 0 ? (string) $probe['height'] : '',
                    'degraded' => $degraded,
                );
            }

            self::log( sprintf( 'image %s: %s', $url, $probe['reason'] ) );

            if ( 'unreachable' === $probe['state'] ) {
                $degraded = true;
            }
        }

        if ( 'unreachable' !== $probe['state'] ) {
            return null;
        }

        return array(
            'url'      => $original_url,
            'width'    => '',
            'height'   => '',
            'degraded' => true,
        );
    }

    /**
     * Check an image and read its size from the first bytes.
     *
     * @since 1.2.0
     * @param string $url Image URL.
     * @return array state: 'ok' (with width and height, 0 when unreadable),
     *               'unusable' (a 4xx other than 408 and 429, not an image,
     *               of unknown size or larger than MAX_IMAGE_BYTES) or
     *               'unreachable' (no response or any other status, such as
     *               5xx, 408 or 429), both with reason.
     */
    private function probe_image( $url ) {
        $response = wp_remote_get(
            $url,
            array(
                'timeout'             => self::IMAGE_TIMEOUT,
                // limit_response_size only discards bytes past the limit;
                // WordPress still downloads the whole file. The Range header
                // keeps the transfer short. The limit only bounds memory on
                // servers that ignore Range.
                'limit_response_size' => self::IMAGE_PROBE_BYTES,
                'headers'             => array( 'Range' => 'bytes=0-' . ( self::IMAGE_PROBE_BYTES - 1 ) ),
            )
        );

        if ( is_wp_error( $response ) ) {
            return array(
                'state'  => 'unreachable',
                'reason' => $response->get_error_message(),
            );
        }

        $status = (int) wp_remote_retrieve_response_code( $response );

        if ( 200 !== $status && 206 !== $status ) {
            // S3 answers 403 for a missing object. Timeouts and rate limits
            // are temporary.
            $missing = $status >= 400 && $status < 500 && ! in_array( $status, array( 408, 429 ), true );

            return array(
                'state'  => $missing ? 'unusable' : 'unreachable',
                'reason' => 'HTTP ' . $status,
            );
        }

        $type = self::header_text( $response, 'content-type' );

        if ( 0 !== stripos( $type, 'image/' ) ) {
            return array(
                'state'  => 'unusable',
                'reason' => 'not an image: ' . $type,
            );
        }

        // A 206 response tells the full file size in Content-Range
        // ("bytes 0-65535/1092021"); a server that ignored Range sends the
        // whole file and its Content-Length.
        $total = 0;

        if ( preg_match( '#/(\d+)\s*$#', self::header_text( $response, 'content-range' ), $matches ) ) {
            $total = (int) $matches[1];
        } elseif ( 200 === $status ) {
            $total = (int) self::header_text( $response, 'content-length' );
        }

        // Without a known size the 8 MB limit cannot be checked, and an image
        // Facebook rejects would be worse than no tags.
        if ( 0 === $total ) {
            return array(
                'state'  => 'unusable',
                'reason' => 'the server did not report the file size',
            );
        }

        if ( $total > self::MAX_IMAGE_BYTES ) {
            return array(
                'state'  => 'unusable',
                'reason' => sprintf( 'too large for Facebook: %.1f MB, the limit is %.0f MB', $total / 1000000, self::MAX_IMAGE_BYTES / 1000000 ),
            );
        }

        // Only the beginning of the file is downloaded, so the parser may
        // complain about the missing tail after it has already read the size.
        $size = @getimagesizefromstring( wp_remote_retrieve_body( $response ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

        return array(
            'state'  => 'ok',
            'width'  => is_array( $size ) ? (int) $size[0] : 0,
            'height' => is_array( $size ) ? (int) $size[1] : 0,
        );
    }

    /**
     * Render the tags.
     *
     * Values changed by the travely_widget_open_graph_tags filter are escaped
     * here as well; empty and non-scalar values are skipped.
     *
     * @since 1.2.0
     * @param array $tags Open Graph property => content.
     * @return string
     */
    private function render_tags( $tags ) {
        $html = "\n" . self::MARKER . "\n";

        foreach ( $tags as $property => $content ) {
            if ( ! is_string( $property ) || ! is_scalar( $content ) || '' === trim( (string) $content ) ) {
                continue;
            }

            $content = (string) $content;
            $content = in_array( $property, array( 'og:url', 'og:image' ), true ) ? esc_url( $content ) : esc_attr( $content );

            if ( '' === $content ) {
                continue;
            }

            $html .= sprintf( '<meta property="%s" content="%s" />' . "\n", esc_attr( $property ), $content );
        }

        return $html;
    }

    /**
     * Find the results widget on the page and the language it is shown in.
     *
     * The widget language is chosen by the first Travely widget on the page:
     * every later widget uses it too (see Travely_Widget_Public's
     * get_page_language()), so a search form above the results decides the
     * language of the results as well. Widgets rendered outside the post
     * content, for example from a theme template, are not seen here.
     *
     * Synced patterns are expanded first, so a widget placed inside one is
     * found as well.
     *
     * @since 1.2.0
     * @param string $content Post content.
     * @return string|null The language attribute of the first Travely widget ('auto' when not set), or null when the page has no results widget.
     */
    public static function find_results_widget_language( $content ) {
        if ( ! is_string( $content ) || '' === $content ) {
            return null;
        }

        $content = self::expand_synced_patterns( $content, array() );

        if ( ! has_shortcode( $content, 'travely-widget-results' ) && ! has_block( 'travely/widget-results', $content ) ) {
            return null;
        }

        return self::first_widget_language( $content );
    }

    /**
     * Read the language attribute of the first Travely widget in the content.
     *
     * Shortcodes and blocks are both stored as text in the post content, so
     * the one with the lower offset comes first on the page.
     *
     * @since 1.2.0
     * @param string $content Post content with synced patterns expanded.
     * @return string The attribute, or 'auto' when it is not set.
     */
    private static function first_widget_language( $content ) {
        $first      = PHP_INT_MAX;
        $attributes = null;
        $shortcodes = array(
            'travely-widget-search',
            'travely-widget-search-country',
            'travely-widget-country',
            'travely-widget-results',
            'travely-widget-best',
        );

        if ( preg_match_all( '/' . get_shortcode_regex( $shortcodes ) . '/', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
            foreach ( $matches as $match ) {
                // [[shortcode]] is escaped and printed as text.
                if ( '[' === $match[1][0] && ']' === $match[6][0] ) {
                    continue;
                }

                $first      = $match[0][1];
                $attributes = shortcode_parse_atts( $match[3][0] );
                break;
            }
        }

        if ( preg_match( '#<!--\s+wp:travely/widget-(?:search|results)(?:\s+(\{.*?\}))?\s+/?-->#s', $content, $match, PREG_OFFSET_CAPTURE ) && $match[0][1] < $first ) {
            $attributes = isset( $match[1] ) && '' !== $match[1][0] ? json_decode( $match[1][0], true ) : array();
        }

        return self::language_attribute( $attributes );
    }

    /**
     * Replace references to synced patterns with their content.
     *
     * @since 1.2.0
     * @param string $content Post content.
     * @param array  $seen    Ids of patterns already expanded on this path, against loops.
     * @return string
     */
    private static function expand_synced_patterns( $content, $seen ) {
        if ( false === strpos( $content, 'wp:block' ) || count( $seen ) >= 5 ) {
            return $content;
        }

        $expanded = preg_replace_callback(
            '#<!--\s+wp:block\s+(\{.*?\})\s+/-->#s',
            function ( $match ) use ( $seen ) {
                $attributes = json_decode( $match[1], true );
                $ref        = ( is_array( $attributes ) && isset( $attributes['ref'] ) ) ? (int) $attributes['ref'] : 0;

                if ( $ref <= 0 || in_array( $ref, $seen, true ) ) {
                    return '';
                }

                $pattern = get_post( $ref );

                if ( ! $pattern instanceof WP_Post || 'wp_block' !== $pattern->post_type || 'publish' !== $pattern->post_status ) {
                    return '';
                }

                $seen[] = $ref;

                return self::expand_synced_patterns( $pattern->post_content, $seen );
            },
            $content
        );

        return is_string( $expanded ) ? $expanded : $content;
    }

    /**
     * Read the language attribute of a shortcode or block.
     *
     * @since 1.2.0
     * @param mixed $attributes Shortcode or block attributes.
     * @return string The attribute, or 'auto' when it is not set.
     */
    private static function language_attribute( $attributes ) {
        return ( is_array( $attributes ) && isset( $attributes['language'] ) && is_string( $attributes['language'] ) )
            ? $attributes['language']
            : 'auto';
    }

    /**
     * Extract a v1 hotel only after validating the complete card. No list,
     * opaque search key or user-controlled URL is passed to the preview API.
     *
     * @param string $token Unpadded Base64URL.
     * @return int Hotel ID or zero.
     */
    public static function short_link_hotel_id( $token ) {
        if ( ! is_string( $token ) || strlen( $token ) > 80 || ! preg_match( '/^[A-Za-z0-9_-]+$/D', $token ) ) {
            return 0;
        }
        $bytes = base64_decode( strtr( $token, '-_', '+/' ), true );
        if ( false === $bytes || strlen( $bytes ) < 13 || rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' ) !== $token ) {
            return 0;
        }
        $end = strlen( $bytes ) - 2;
        $crc = 0xffff;
        for ( $i = 0; $i < $end; ++$i ) {
            $crc ^= ord( $bytes[ $i ] ) << 8;
            for ( $bit = 0; $bit < 8; ++$bit ) {
                $crc = ( ( $crc << 1 ) ^ ( ( $crc & 0x8000 ) ? 0x1021 : 0 ) ) & 0xffff;
            }
        }
        if ( pack( 'n', $crc ) !== substr( $bytes, $end ) || 1 !== ord( $bytes[0] ) ) {
            return 0;
        }
        $flags = ord( $bytes[1] );
        if ( ! in_array( $flags, array( 1, 3, 5 ), true ) ) {
            return 0;
        }
        $offset = 2;
        // The plugin's existing preview API accepts at most nine digits.
        $read = static function ( $max = 999999999 ) use ( $bytes, $end, &$offset ) {
            $value = 0;
            for ( $place = 1; $offset < $end && $place <= max( 1, $max ); $place *= 128 ) {
                $byte   = ord( $bytes[ $offset++ ] );
                $value += ( $byte & 127 ) * $place;
                if ( $value > $max ) {
                    return -1;
                }
                if ( $byte < 128 ) {
                    return ( 1 !== $place && 0 === $byte ) ? -1 : $value;
                }
            }
            return -1;
        };
        if ( $read() < 1 || $read() < 1 || ( 1 !== $flags && $read() < 1 ) ) {
            return 0;
        }
        $first = $read( 2921939 );
        if ( $first < 0 || $read( 2921939 - $first ) < 0 ) {
            return 0;
        }
        $nights = $read( 28 );
        if ( $nights < 1 || $read( 28 - $nights ) < 0 || $read( 15 ) < 1 ) {
            return 0;
        }
        $children = $read( 5 );
        if ( $children < 0 ) {
            return 0;
        }
        for ( $i = 0; $i < $children; ++$i ) {
            if ( $read( 17 ) < 0 ) {
                return 0;
            }
        }
        $hotel = $read();

        return $hotel > 0 && $offset === $end ? $hotel : 0;
    }

    /**
     * Find what the iframe route kept in ?path points to.
     *
     * Tour card: /tour-search/tours/<searchKey>/<hotelId>[/<tourKey>]. The
     * search key expires, so only the hotel id is used.
     * Best tour: /tour-search/best/<bestId>. Any query after the id (the
     * Share button copies the best tour filters there) is ignored: the best
     * tour itself says which hotel it is about now (see BEST_TTL).
     *
     * @since 1.2.0
     * @param string $path Value of the ?path query parameter.
     * @return array|null type ('hotel' or 'best') and id, or null for any other route.
     */
    public static function parse_path( $path ) {
        if ( ! is_string( $path ) || '' === $path ) {
            return null;
        }

        // Match the loader's single extra decode for double-encoded legacy paths.
        // Leave escaped separators inside an already unpacked search key intact.
        if ( 0 === stripos( $path, '%2f' ) ) {
            if ( preg_match( '/%(?![0-9a-f]{2})/i', $path ) ) {
                return null;
            }
            $path = rawurldecode( $path );
            if ( ! preg_match( '//u', $path ) ) {
                return null;
            }
        }

        $without_hash = explode( '#', $path, 2 );
        $route        = explode( '?', $without_hash[0], 2 );
        $patterns     = array(
            'hotel' => '#^/tour-search/tours/[^/]+/(\d{1,9})(?:/|$)#',
            'best'  => '#^/tour-search/best/(\d{1,9})/?$#',
        );

        foreach ( $patterns as $type => $pattern ) {
            if ( preg_match( $pattern, $route[0], $matches ) && (int) $matches[1] > 0 ) {
                return array(
                    'type' => $type,
                    'id'   => (int) $matches[1],
                );
            }
        }

        return null;
    }

    /**
     * Get the only hotel of a best tour.
     *
     * @since 1.2.0
     * @param mixed $hotel_ids searchParams.hotelIds of the best tour.
     * @return int Hotel id, or 0 when the list does not name exactly one hotel.
     */
    public static function single_hotel_id( $hotel_ids ) {
        if ( ! is_array( $hotel_ids ) ) {
            return 0;
        }

        $hotel_id = 0;

        foreach ( $hotel_ids as $id ) {
            $id = ( is_int( $id ) || ( is_string( $id ) && preg_match( '/^\d{1,9}$/', $id ) ) ) ? (int) $id : 0;

            if ( $id <= 0 || ( 0 !== $hotel_id && $id !== $hotel_id ) ) {
                return 0;
            }

            $hotel_id = $id;
        }

        return $hotel_id;
    }

    /**
     * Build the title: hotel name and stars first, so that when Facebook or a
     * messenger shortens a long title, it cuts the place, not the name.
     *
     * @since 1.2.0
     * @param array $hotel name, stars, region, country.
     * @return string For example "Sunrise Remal Beach 5* — Sharm-El-Sheikh, Egypt".
     */
    public static function build_title( $hotel ) {
        $title = trim( $hotel['name'] . ' ' . $hotel['stars'] );
        $place = self::build_place( $hotel );

        return '' === $place ? $title : $title . ' — ' . $place;
    }

    /**
     * Build the place: resort and country, without empty or repeated parts.
     *
     * @since 1.2.0
     * @param array $hotel region, country.
     * @return string
     */
    public static function build_place( $hotel ) {
        $parts = array();

        foreach ( array( $hotel['region'], $hotel['country'] ) as $part ) {
            if ( '' !== $part && ! in_array( $part, $parts, true ) ) {
                $parts[] = $part;
            }
        }

        return implode( ', ', $parts );
    }

    /**
     * Build the description: the first sentence of the hotel description.
     *
     * When no sentence end is found, or the sentence is longer than the limit,
     * the text is cut at a word boundary and ends with '…'.
     *
     * @since 1.2.0
     * @param string $html  Hotel description, HTML.
     * @param int    $limit Maximum length, in characters.
     * @return string
     */
    public static function build_excerpt( $html, $limit ) {
        $text = self::plain_text( $html );

        if ( '' === $text ) {
            return '';
        }

        // The first sentence ends with punctuation followed by a space or the
        // end of the text. The minimum length skips leading abbreviations.
        if ( preg_match( '/^(.{20,}?[.!?…])(?:\s|$)/su', $text, $matches ) ) {
            $text = $matches[1];
        }

        if ( mb_strlen( $text, 'UTF-8' ) <= $limit ) {
            return $text;
        }

        $cut     = mb_substr( $text, 0, $limit - 1, 'UTF-8' );
        $trimmed = preg_replace( '/\s+\S*$/u', '', $cut );

        if ( is_string( $trimmed ) && '' !== $trimmed ) {
            $cut = $trimmed;
        }

        // rtrim() works on bytes and would break multibyte letters here.
        $trimmed = preg_replace( '/[\s,;:\-–—]+$/u', '', $cut );

        return ( is_string( $trimmed ) ? $trimmed : $cut ) . '…';
    }

    /**
     * Turn description HTML into a single line of plain text.
     *
     * @since 1.2.0
     * @param string $html HTML.
     * @return string
     */
    private static function plain_text( $html ) {
        $html = (string) $html;

        // Keep words of neighbouring block elements apart.
        $html = preg_replace( '#<(?:br|/p|/li|/div|/h[1-6])\b[^>]*>#i', ' ', $html );
        $text = html_entity_decode( strip_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $text = preg_replace( '/[\s\x{00A0}]+/u', ' ', $text );

        return trim( (string) $text );
    }

    /**
     * Get the URL of the wide variant of a Travely media image.
     *
     * The media server stores it next to the original with the "-1.95" suffix.
     *
     * @since 1.2.0
     * @param string $url Original image URL.
     * @return string Variant URL, or an empty string when the URL has no file
     *                extension or already is the variant.
     */
    public static function variant_url( $url ) {
        if ( ! preg_match( '#^([^?\#]*/[^/?\#]+)(\.[a-z0-9]{2,5})((?:[?\#].*)?)$#i', (string) $url, $matches ) ) {
            return '';
        }

        if ( '-1.95' === substr( $matches[1], -5 ) ) {
            return '';
        }

        return $matches[1] . '-1.95' . $matches[2] . $matches[3];
    }

    /**
     * Remove Open Graph meta tags from HTML.
     *
     * Only <meta> tags whose property (or, incorrectly, name) starts with
     * "og:" are removed. Twitter tags, JSON-LD and the canonical link stay.
     *
     * @since 1.2.0
     * @param string $html wp_head output.
     * @return string
     */
    public static function strip_og_tags( $html ) {
        $stripped = preg_replace(
            '/<meta\b[^>]*?\b(?:property|name)\s*=\s*(["\']?)og:[^>]*>[ \t]*(?:\r?\n)?/i',
            '',
            (string) $html
        );

        return is_string( $stripped ) ? $stripped : (string) $html;
    }

    /**
     * Build a failed lookup.
     *
     * @since 1.2.0
     * @param string $reason What went wrong, for the debug log and the cached entry.
     * @param string $scope  What the failure is remembered for: 'site' (the API
     *                       did not answer), 'entry' (this cache entry: a hotel
     *                       or best tour the API returned) or 'request'
     *                       (nothing is stored). See lookup().
     * @return array
     */
    private static function failure( $reason, $scope ) {
        return array(
            'ok'     => false,
            'reason' => $reason,
            'scope'  => $scope,
        );
    }

    /**
     * Count one uncached lookup against the per-minute limit of the site.
     *
     * The window is the clock minute. Reading and writing the count is not
     * atomic, so concurrent requests can overshoot the limit (at worst by the
     * number of PHP workers); the load stays bounded.
     *
     * @since 1.2.0
     * @return bool Whether the lookup may run.
     */
    private static function take_lookup_budget() {
        $minute = intdiv( time(), 60 );
        $budget = get_transient( self::BUDGET_KEY );

        if ( ! is_array( $budget ) || ! isset( $budget['minute'], $budget['count'] ) || (int) $budget['minute'] !== $minute ) {
            $budget = array(
                'minute' => $minute,
                'count'  => 0,
            );
        }

        if ( $budget['count'] >= self::LOOKUPS_PER_MINUTE ) {
            return false;
        }

        $budget['count']++;
        set_transient( self::BUDGET_KEY, $budget, 2 * MINUTE_IN_SECONDS );

        return true;
    }

    /**
     * Read a response header as a string.
     *
     * @since 1.2.0
     * @param array  $response HTTP API response.
     * @param string $name     Header name.
     * @return string
     */
    private static function header_text( $response, $name ) {
        $value = wp_remote_retrieve_header( $response, $name );

        return is_array( $value ) ? (string) reset( $value ) : (string) $value;
    }

    /**
     * Shorten a response body to one line for the log.
     *
     * @since 1.2.0
     * @param string $text Response body.
     * @return string
     */
    private static function snippet( $text ) {
        $text = preg_replace( '/\s+/', ' ', (string) $text );

        return substr( trim( (string) $text ), 0, 200 );
    }

    /**
     * Read a nested string value.
     *
     * @since 1.2.0
     * @param array $data Decoded JSON.
     * @param array $keys Path of keys.
     * @return string Trimmed value, or an empty string.
     */
    private static function text_at( $data, $keys ) {
        foreach ( $keys as $key ) {
            if ( ! is_array( $data ) || ! isset( $data[ $key ] ) ) {
                return '';
            }

            $data = $data[ $key ];
        }

        return is_string( $data ) ? trim( $data ) : '';
    }

    /**
     * Write a diagnostic message to the PHP error log. Only with WP_DEBUG.
     *
     * @since 1.2.0
     * @param string $message Message.
     */
    private static function log( $message ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            error_log( 'Travely Widget Open Graph: ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        }
    }
}
