<?php
/**
 * Shared editorial guidance for BrandDad articles, images, captions, and agents.
 *
 * These are operator instructions. They are not customer-facing copy.
 * Ideas are adapted for BrandDad. Do not paste another product's prompt text onto a site.
 *
 * @package BrandDad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( function_exists( 'bds_edprompt_scene' ) ) {
	return;
}

/**
 * Plain text. Works in the test runner and inside WordPress.
 *
 * @param string $text Text.
 * @return string
 */
function bds_edprompt_plain( $text ) {
	$text = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( (string) $text ) : strip_tags( (string) $text );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$text = preg_replace( '/\s+/', ' ', (string) $text );
	return trim( (string) $text );
}

/**
 * A scene is generic when a desk, notebook, calculator, laptop, or phone is the subject.
 *
 * @param string $scene Scene.
 * @return bool
 */
function bds_edprompt_scene_is_generic( $scene ) {
	return (bool) preg_match( '/\b(desk|notebook|calculator|laptop|phone|smartphone)\b/i', bds_edprompt_plain( $scene ) );
}

/**
 * Topic-specific scene. The craft is one action, a real place, and a stated light.
 * Desk, notebook, calculator, laptop, and phone are never the subject.
 *
 * @param string $title Title.
 * @param string $slug Slug.
 * @return array{subject:string,scene:string,support:string,angle:string}
 */
function bds_edprompt_topic_scene( $title, $slug ) {
	$hay    = strtolower( bds_edprompt_plain( $title . ' ' . $slug ) );
	$angles = array(
		'Eye-level from across the street, the action sharp and the background soft.',
		'A low crouch near the subject, with the place still readable behind it.',
		'From the doorway, looking into the work, late-day light from outside.',
		'A medium distance, one action sharp, weather and street soft behind it.',
	);
	$n      = abs( crc32( strtolower( (string) $slug . '|' . $title ) ) ) % count( $angles );
	$angle  = $angles[ $n ];
	$support_angle = $angles[ ( $n + 2 ) % count( $angles ) ];
	$scene  = array(
		'subject' => 'a person doing the work the article describes, in the place where that work happens',
		'scene'   => 'A shop owner handling the specific work of the article inside that shop, with the tools of the trade visible and the street soft behind the doorway. ' . $angle,
		'support' => 'A closer view of the same work, hands and materials sharp, the rest of the shop soft. ' . $support_angle,
		'angle'   => $angle,
		'support_angle' => $support_angle,
	);
	if ( preg_match( '/gitex|ces\b|expo|conference|trade show|summit/', $hay ) ) {
		$scene['subject'] = 'visitors walking an unnamed exhibition aisle';
		$scene['scene']   = 'Visitors walking a wide exhibition aisle between unnamed booths. Overhead light, no readable booth names. ' . $angle;
		$scene['support'] = 'A closer view of an unnamed booth counter and a visitor stopped in front of it. No readable names. ' . $support_angle;
	} elseif ( preg_match( '/food|restaurant|cafe|menu|dish/', $hay ) ) {
		$scene['subject'] = 'a finished dish on a service pass';
		$scene['scene']   = 'A finished dish on a worn wooden service pass, steam rising, the cook\'s hands just leaving the frame. Side light. ' . $angle;
		$scene['support'] = 'The same dish from above, ingredients visible, the kitchen soft behind it. ' . $support_angle;
	} elseif ( preg_match( '/gift card|gift-card/', $hay ) ) {
		$scene['subject'] = 'an unmarked envelope passed across a shop counter';
		$scene['scene']   = 'Hands passing a plain unmarked envelope across a shop counter. Warm interior light. The envelope has no names or numbers. ' . $angle;
		$scene['support'] = 'The unmarked envelope resting on the counter beside a wrapped parcel. No names or numbers. ' . $support_angle;
	} elseif ( preg_match( '/travel|hotel|tour|visitor/', $hay ) ) {
		$scene['subject'] = 'travelers meeting a guide outside a local building';
		$scene['scene']   = 'Two travelers with one suitcase meeting a local guide outside a low city building. Daylight. The entrance and the meeting are sharp. ' . $angle;
		$scene['support'] = 'The suitcase and the building entrance, the people soft in the background. ' . $support_angle;
	} elseif ( preg_match( '/message|whatsapp|contact/', $hay ) && preg_match( '/business|shop|listing/', $hay ) ) {
		$scene['subject'] = 'a customer deciding whether to enter a hardware shop';
		$scene['scene']   = 'A customer standing on a wet sidewalk in front of an open hardware shop, looking toward the person at the counter. The doorway and the tools on the wall are sharp. ' . $angle;
		$scene['support'] = 'The hardware counter and the tools on the wall, with the customer soft in the doorway. ' . $support_angle;
	} elseif ( preg_match( '/pay|price|cost|fee|pricing/', $hay ) ) {
		$scene['subject'] = 'a fee conversation in a cafe';
		$scene['scene']   = 'A cafe owner and a freelancer at a marble corner table with one printed fee sheet and two coffee cups. Afternoon light from the window. The conversation and the cafe are sharp. ' . $angle;
		$scene['support'] = 'The printed fee sheet and the two cups on the marble table, the cafe window soft behind them. No screen. ' . $support_angle;
	} elseif ( preg_match( '/social media manager|marketing assistant|ai marketing/', $hay ) ) {
		$scene['subject'] = 'a product being arranged in a workshop while a colleague watches';
		$scene['scene']   = 'A maker arranging a ceramic product on a workshop bench while a colleague watches from the studio doorway. Window light from the left. The product and the two people are sharp. ' . $angle;
		$scene['support'] = 'The ceramic product on the workshop bench, the colleague soft in the doorway. ' . $support_angle;
	} elseif ( preg_match( '/listing|directory|checklist/', $hay ) ) {
		$scene['subject'] = 'a baker comparing a window display with a paper list';
		$scene['scene']   = 'A baker in a shop doorway comparing a window display of bread and fruit with a short paper list. Late-day street light. The awning, sidewalk, and loaves are sharp. ' . $angle;
		$scene['support'] = 'The paper list held against the bread in the window, the street soft outside. ' . $support_angle;
	}
	return $scene;
}

/**
 * Decide whether a planned scene is specific enough to generate.
 * This does not look at pixels. The image step checks the file after it is drawn.
 *
 * @param string $title Title.
 * @param string $html Article HTML. Used only to know that a body exists.
 * @param string $slug Slug.
 * @return array<string,mixed>
 */
function bds_edprompt_visual_plan( $title, $html, $slug ) {
	$title = bds_edprompt_plain( $title );
	$slug  = strtolower( (string) preg_replace( '/[^a-z0-9-]+/', '', strtolower( (string) $slug ) ) );
	$words = preg_split( '/[^a-z0-9]+/', strtolower( $title ), -1, PREG_SPLIT_NO_EMPTY );
	$stop  = array( 'a', 'an', 'the', 'and', 'or', 'to', 'for', 'of', 'in', 'on', 'before', 'you', 'your', 'how', 'what', 'with', 'from', 'that', 'this', 'is', 'are', 'vs', 'versus' );
	$keep  = array();
	if ( is_array( $words ) ) {
		foreach ( $words as $word ) {
			if ( strlen( $word ) < 4 || in_array( $word, $stop, true ) ) {
				continue;
			}
			if ( preg_match( '/^(desk|notebook|calculator|laptop|phone|smartphone)$/', $word ) ) {
				continue;
			}
			$keep[] = $word;
		}
	}
	$topic = bds_edprompt_topic_scene( $title, $slug );
	if ( 'a person doing the work the article describes, in the place where that work happens' === $topic['subject'] && $keep ) {
		$phrase           = implode( ' ', array_slice( $keep, 0, 4 ) );
		$topic['subject'] = $phrase;
		$topic['scene']   = 'A street-level photograph of ' . $phrase . ' as one person mid-action in the place that work belongs. The materials of that work are sharp. Daylight. ' . $topic['angle'];
		$topic['support'] = 'A closer view of the materials used for ' . $phrase . ', hands in frame and the place soft behind them. ' . $topic['support_angle'];
	}
	$scene = bds_edprompt_plain( $topic['scene'] );
	$generic = bds_edprompt_scene_is_generic( $scene ) || bds_edprompt_scene_is_generic( $topic['support'] );
	$mapped = false !== strpos( $scene, 'unnamed' )
		|| false !== strpos( $scene, 'dish' )
		|| false !== strpos( $scene, 'envelope' )
		|| false !== strpos( $scene, 'travelers' )
		|| false !== strpos( $scene, 'hardware' )
		|| false !== strpos( $scene, 'fee sheet' )
		|| false !== strpos( $scene, 'ceramic' )
		|| false !== strpos( $scene, 'baker' )
		|| false !== strpos( $scene, 'shop owner' );
	$overlap = 0;
	$scene_l = strtolower( $scene );
	foreach ( $keep as $word ) {
		if ( false !== strpos( $scene_l, $word ) ) {
			++$overlap;
		}
	}
	$score = 0;
	if ( $mapped ) {
		$score += 40;
	} elseif ( $overlap >= 1 && count( $keep ) > 0 ) {
		$score += 25;
	}
	if ( ! $generic ) {
		$score += 30;
	}
	if ( preg_match( '/light|daylight|afternoon|morning/', $scene_l ) ) {
		$score += 10;
	}
	if ( preg_match( '/street|doorway|crouch|distance/', strtolower( $topic['angle'] ) ) ) {
		$score += 10;
	}
	if ( '' !== $topic['support'] && $topic['support'] !== $topic['scene'] ) {
		$score += 10;
	}
	$holds = array();
	if ( $generic ) {
		$holds[] = 'image_generic';
	}
	if ( $score < 70 || '' === $scene ) {
		$holds[] = 'image_visual';
	}
	$event = (bool) preg_match( '/gitex|ces\b|expo|conference|trade show|summit/', strtolower( $title . ' ' . $slug ) );
	$alt   = 'Generated editorial scene. ' . $scene;
	if ( $event ) {
		$alt = 'Generated editorial scene, not a photograph of the named event. ' . $scene;
	}
	if ( strlen( $alt ) > 180 ) {
		$alt = substr( $alt, 0, 177 ) . '.';
	}
	$body  = bds_edprompt_plain( $html );
	return array(
		'title'            => $title,
		'subject'          => $topic['subject'],
		'scene'            => $scene,
		'support_scene'    => bds_edprompt_plain( $topic['support'] ),
		'angle'            => $topic['angle'],
		'depiction'        => 'generated_editorial_scene',
		'generic'          => $generic,
		'relevance'        => in_array( 'image_visual', $holds, true ) || $generic ? 'fail' : 'pass',
		'quality'          => $generic ? 'fail' : 'pass',
		'score'            => $score,
		'public_alt'       => $alt,
		'holds'            => array_values( array_unique( $holds ) ),
		'long_article'     => str_word_count( $body ) >= 500,
		'authorized'       => false,
	);
}

/**
 * Scene line for a cover caption. Empty when the plan fails.
 *
 * @param string $title Title.
 * @return string
 */
function bds_edprompt_scene( $title ) {
	$plan = bds_edprompt_visual_plan( $title, '', '' );
	if ( ! empty( $plan['holds'] ) ) {
		return '';
	}
	return (string) $plan['public_alt'];
}

/**
 * Alt text for a cover. Describes the planned scene. Does not name a real customer.
 *
 * @param string $title Title.
 * @return string
 */
function bds_edprompt_cover_alt( $title ) {
	$alt = bds_edprompt_scene( $title );
	if ( '' === $alt ) {
		$alt = 'Generated editorial scene. ' . bds_edprompt_plain( $title );
	}
	if ( strlen( $alt ) > 180 ) {
		$alt = substr( $alt, 0, 177 ) . '.';
	}
	return $alt;
}

/**
 * Guidance the editorial jobs should keep using.
 *
 * @return array<string,array<int,string>>
 */
function bds_edprompt_library() {
	return array(
		'photography' => array(
			'Use one action in a real place, with the light and the camera position stated. Keep the subject sharp and the background soft.',
			'Do not use a desk, notebook, calculator, laptop, or phone as the subject.',
			'Leave logos, readable signs, and famous faces out of the frame.',
			'Give every article its own cover. An article of 500 words or more gets a second picture from a different angle.',
			'Name the file from the article slug. Alt text describes the scene and says it is generated when it is generated.',
			'A generated scene is not a photograph of a named person, business, venue, or event.',
			'A real business, creator, venue, or event uses a photograph already stored on this site and marked as an authorized photograph. Do not fetch one from the public web.',
		),
		'editorial'   => array(
			'Open on the reader problem, then the useful distinction, then one next step.',
			'Write in short paragraphs. Prefer a specific detail over a slogan.',
			'Check names, prices, dates, and links against a page we control or a source we fetched. Leave out anything we cannot verify.',
			'Match the search: a comparison stays a comparison, a checklist stays a checklist.',
			'The headline should say who it is for and what they will be able to decide.',
		),
		'social'      => array(
			'One idea per post. The first line should be understandable without the link.',
			'Ask a question the reader can answer from their own business.',
			'Keep each network caption in its own voice. Do not post the same article twice in one day.',
			'Reply to a real comment with the point they raised. Do not paste a pitch as the reply.',
			'Reddit stays held until the community allows the link. X stays off until an authorized account is connected.',
		),
		'sales'       => array(
			'Offer the thing the article already discussed. Do not bolt on a second product.',
			'Directory: a basic listing is free and is reviewed before it goes live.',
			'Social: AI Business Essentials is a 7-day trial, then $29.99 a month. A card is required, and drafts stay in the customer approval.',
			'Say the price once. No countdown, no fake scarcity, no guaranteed rankings, no invented reviews.',
		),
		'agents'      => array(
			'Read the holds before publishing. An empty hold list is the only publish path.',
			'A 429 means wait. Do not retry the editorial user in the same hour.',
			'Keep Make scenarios 5078294, 5078295, 1717130, 5079430, 5078841, and 5078845 as they are.',
			'Do not install a new plugin, skill, or connector to finish an article.',
			'If a file write fails, leave the previous file in place and record the error privately.',
		),
	);
}
