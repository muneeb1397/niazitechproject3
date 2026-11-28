<?php
/**
 * Greater Melbourne service area data.
 *
 * Source: postcode ranges are an approximation of the ABS "Greater Melbourne"
 * Greater Capital City Statistical Area, cross-checked against Australia Post
 * postcode listings (Melbourne metro, Sunbury/Melton/Bacchus Marsh outskirts,
 * the Mornington Peninsula, and the south-east growth corridor to Pakenham,
 * Cranbourne and Clyde). Edges are approximate: confirm with the client which
 * outer suburbs they actually service and edit this file if needed.
 *
 * Returns array( 'ranges' => array( array( from, to ), ... ), 'suburbs' => array( 'name' => 'postcode' ) )
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'ranges'  => array(
		array( 3000, 3207 ), // Inner and middle Melbourne, bayside, Port Phillip, Frankston edge.
		array( 3335, 3340 ), // Rockbank, Melton, Bacchus Marsh outskirts.
		array( 3427, 3429 ), // Sunbury, Diggers Rest, Bulla.
		array( 3750, 3810 ), // Whittlesea, Epping North, Mernda, Lilydale, Yarra Valley edge, Berwick, Pakenham.
		array( 3910, 3944 ), // Frankston South, Mornington Peninsula.
		array( 3975, 3978 ), // Lyndhurst, Cranbourne, Clyde.
	),
	'suburbs' => array(
		'melbourne' => 3000, 'docklands' => 3008, 'southbank' => 3006, 'south wharf' => 3006,
		'east melbourne' => 3002, 'west melbourne' => 3003, 'st kilda road' => 3004, 'carlton' => 3053,
		'north melbourne' => 3051, 'parkville' => 3052, 'fitzroy' => 3065, 'collingwood' => 3066,
		'abbotsford' => 3067, 'clifton hill' => 3068, 'northcote' => 3070, 'thornbury' => 3071,
		'preston' => 3072, 'reservoir' => 3073, 'thomastown' => 3074, 'lalor' => 3075, 'epping' => 3076,
		'heidelberg' => 3084, 'ivanhoe' => 3079, 'eaglemont' => 3084, 'rosanna' => 3084, 'macleod' => 3085,
		'watsonia' => 3087, 'greensborough' => 3088, 'eltham' => 3095, 'diamond creek' => 3089,
		'hurstbridge' => 3099, 'doncaster' => 3108, 'templestowe' => 3106, 'bulleen' => 3105,
		'box hill' => 3128, 'blackburn' => 3130, 'nunawading' => 3131, 'mitcham' => 3132,
		'ringwood' => 3134, 'croydon' => 3136, 'lilydale' => 3140, 'mooroolbark' => 3138,
		'richmond' => 3121, 'cremorne' => 3121, 'burnley' => 3121, 'hawthorn' => 3122, 'kew' => 3101,
		'camberwell' => 3124, 'canterbury' => 3126, 'surrey hills' => 3127, 'balwyn' => 3103,
		'glen iris' => 3146, 'malvern' => 3144, 'armadale' => 3143, 'toorak' => 3142, 'south yarra' => 3141,
		'prahran' => 3181, 'windsor' => 3181, 'st kilda' => 3182, 'elwood' => 3184, 'brighton' => 3186,
		'sandringham' => 3191, 'black rock' => 3193, 'mentone' => 3194, 'mordialloc' => 3195,
		'chelsea' => 3196, 'carrum' => 3197, 'seaford' => 3198, 'frankston' => 3199, 'langwarrin' => 3910,
		'mornington' => 3931, 'mount eliza' => 3930, 'rosebud' => 3939, 'sorrento' => 3943,
		'caulfield' => 3162, 'elsternwick' => 3185, 'carnegie' => 3163, 'murrumbeena' => 3163,
		'oakleigh' => 3166, 'clayton' => 3168, 'springvale' => 3171, 'dandenong' => 3175,
		'noble park' => 3174, 'glen waverley' => 3150, 'mulgrave' => 3170, 'wheelers hill' => 3150,
		'narre warren' => 3805, 'berwick' => 3806, 'pakenham' => 3810, 'cranbourne' => 3977,
		'clyde' => 3978, 'hallam' => 3803, 'endeavour hills' => 3802, 'doveton' => 3177,
		'footscray' => 3011, 'seddon' => 3011, 'yarraville' => 3013, 'newport' => 3015,
		'williamstown' => 3016, 'altona' => 3018, 'sunshine' => 3020, 'st albans' => 3021,
		'deer park' => 3023, 'tarneit' => 3029, 'werribee' => 3030, 'hoppers crossing' => 3029,
		'point cook' => 3030, 'laverton' => 3028, 'truganina' => 3029, 'wyndham vale' => 3024,
		'melton' => 3337, 'caroline springs' => 3023, 'sydenham' => 3037, 'taylors lakes' => 3038,
		'keilor' => 3036, 'essendon' => 3040, 'moonee ponds' => 3039, 'ascot vale' => 3032,
		'flemington' => 3031, 'kensington' => 3031, 'brunswick' => 3056, 'coburg' => 3058,
		'pascoe vale' => 3044, 'glenroy' => 3046, 'broadmeadows' => 3047, 'craigieburn' => 3064,
		'roxburgh park' => 3064, 'sunbury' => 3429, 'tullamarine' => 3043, 'airport west' => 3042,
		'bundoora' => 3083, 'mill park' => 3082, 'south morang' => 3752, 'mernda' => 3754,
		'doreen' => 3754, 'whittlesea' => 3757, 'wollert' => 3750, 'epping north' => 3076,
		'hampton' => 3188, 'cheltenham' => 3192, 'moorabbin' => 3189, 'bentleigh' => 3204,
		'ormond' => 3204, 'mckinnon' => 3204, 'highett' => 3190, 'beaumaris' => 3193,
		'port melbourne' => 3207, 'albert park' => 3206, 'middle park' => 3206, 'south melbourne' => 3205,
		'brunswick east' => 3057, 'fairfield' => 3078, 'alphington' => 3078, 'bayswater' => 3153,
		'boronia' => 3155, 'knoxfield' => 3180, 'rowville' => 3178, 'scoresby' => 3179,
		'wantirna' => 3152, 'vermont' => 3133, 'forest hill' => 3131, 'burwood' => 3125,
		'ashburton' => 3147, 'ashwood' => 3147, 'chadstone' => 3148, 'huntingdale' => 3166,
	),
);
