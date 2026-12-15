<?php
require_once __DIR__ . '/../travely-widget/public/class-travely-widget-open-graph.php';

foreach ( array(
    'AQEBxAL_TgADAAIAshQ7AQ' => 2610,
    'AQEBwQLyVwIHAAIAASpy'   => 1,
    'AQABxAL_TgADAAIAAxUDAkFJAgEFGwUEZGVzY8gz' => 0,
    'AQEBxAL_TgADAAIAshQ7'   => 0,
    'AQEBxAL_TgADAAIAshQ7AR' => 0,
    'AQEBxAL_TgADAAIAshQ7AA' => 0,
    'invalid?'               => 0,
) as $token => $expected ) {
    if ( Travely_Widget_Open_Graph::short_link_hotel_id( $token ) !== $expected ) {
        throw new RuntimeException( 'Invalid hotel preview for ' . $token );
    }
}

$card  = 't=AQEBxAL_TgADAAIAshQ7AQ';
$hotel = array( 'type' => 'hotel', 'id' => 2610 );
$escaped_route = '/tour-search/tours/key%2Fone/2610/offer%3Ftwo?filter[adultCount]=2';
$double_path   = 'path=' . rawurlencode( rawurlencode( $escaped_route ) );
$path  = 'path=' . rawurlencode( '/tour-search/tours/old/42/key?filter[childAges]=5&filter[childAges]=5' );

foreach ( array(
    'path=' . rawurlencode( $escaped_route )           => $hotel,
    $double_path                                       => $hotel,
    $double_path . '%25ZZ'                             => null,
    $double_path . '%25FF'                             => null,
    'path=' . rawurlencode( rawurlencode( '//other.invalid' . $escaped_route ) ) => null,
    'path=' . rawurlencode( rawurlencode( rawurlencode( $escaped_route ) ) )     => null,
    'path=' . rawurlencode( rawurlencode( '/tour-search/best/15' ) )             => array( 'type' => 'best', 'id' => 15 ),
    $card . '&language=eng'                             => $hotel,
    'booking=false&bKey=b&searchKey=s&' . $card         => $hotel,
    'booking=true&searchKey=s&' . $card                 => $hotel,
    'booking=true&bKey=b&searchKey=&' . $card           => $hotel,
    'booking=true&bKey=b&searchKey=s&' . $card          => null,
    't=invalid&' . $card                                => null,
    $card . '&%74=AQEBwQLyVwIHAAIAASpy'                 => null,
    $card . '&path='                                    => null,
    $card . '&' . $path                                 => array( 'type' => 'hotel', 'id' => 42 ),
    'path=/tour-search/best/15&' . $path . '&' . $card  => array( 'type' => 'best', 'id' => 15 ),
) as $query => $expected ) {
    if ( Travely_Widget_Open_Graph::parse_query( $query ) !== $expected ) {
        throw new RuntimeException( 'Unexpected preview target for ' . $query );
    }
}
echo "Short tour previews passed\n";
