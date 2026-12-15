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
$path  = 'path=' . rawurlencode( '/tour-search/tours/old/42/key?filter[childAges]=5&filter[childAges]=5' );

foreach ( array(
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
