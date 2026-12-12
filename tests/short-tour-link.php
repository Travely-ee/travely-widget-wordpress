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
echo "Short tour previews passed\n";
