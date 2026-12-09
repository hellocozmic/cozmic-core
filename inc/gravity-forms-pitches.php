<?php
/**
 * Sales pitches go to Spam.
 *
 * The honeypot stops dumb bots. What reaches a small business through its
 * contact form now is mostly people, or AI writing for people, selling
 * something: SEO, virtual assistants, "I built an AI agent for your business",
 * business brokers, review schemes, roofing crews. A trial over 787 real
 * messages on five Cozmic sites (2025-06 to 2026-12) found about a third of
 * them were this kind of pitch or link spam, and no CAPTCHA or security
 * question stops a person typing.
 *
 * So each message is scored against phrases that pitches use and customers do
 * not. A strong phrase ("lead generation", "business broker") is worth 3, a weak
 * one ("I came across your website") 2, and links, link markup and non-Latin
 * scripts add more. A message needs two signals, a score of 4, to count. In the
 * trial that caught 272 messages, none of them a real enquiry, and let about a
 * quarter of the pitches through. That balance is deliberate: a missed pitch
 * costs the client one annoying email, a caught customer costs them the job.
 *
 * A caught message is never deleted. Gravity Forms files it under Entries >
 * Spam with a note saying why, sends no notification, and "Not spam" restores
 * it. Forms that take payment are never scored, so a donation or an order is
 * never held back.
 *
 * Everything here no-ops when Gravity Forms is not installed.
 *
 * @package CozmicCore
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The phrases that mark a pitch, keyed by a short name that ends up in the
 * entry note. Each entry is [ weight, pattern ]; patterns run against the
 * message lowercased with its whitespace collapsed.
 *
 * Filter `cozmic_core_gf_pitch_rules` to add a phrase for one site, or to drop
 * one that its real customers use (an agency's own site gets enquiries about
 * SEO and websites, so it would unset `seo`, `web-pitch` and `marketing`).
 *
 * @return array<string, array{0: int, 1: string}>
 */
function cozmic_core_gf_pitch_rules(): array {
	$rules = array(
		// Strong: phrases a customer asking for a service does not write.
		'seo'           => array( 3, '/\bseo\b|search engine optimi/' ),
		'google-rank'   => array( 3, '/(first|top|1st) page (of|on) google|rank(ing)? (higher|better|#?1|on google|in google)|google rankings?/' ),
		'ai-search'     => array( 3, '/ai[- ]driven search|\bai search|chatgpt|\bllms?\b|generative engine|\baeo\b/' ),
		'backlinks'     => array( 3, '/back ?links?|guest post|link building|domain authority/' ),
		'article'       => array( 3, '/(publish|publishing|write|contribute) (a|an|your|my)? ?(relevant |guest |sponsored )?(article|blog post|guest post)|sponsored post/' ),
		'web-pitch'     => array( 3, '/web ?design (services|agency|company)|redesign(ing)? your (website|site)|(build|create|develop) (you )?a (new|modern|professional) (website|app)|website development services/' ),
		'leads-pitch'   => array( 3, '/lead generation|generate (more |qualified |new )?(leads|customers|appointments)|appointment setting|more (leads|customers|calls|clients) (for|to) your/' ),
		'outsourcing'   => array( 3, '/virtual assistants?|outsourc|white ?label|offshore/' ),
		'funding'       => array( 3, '/merchant cash|business (loan|funding|financing|credit)|working capital|sba loan|funding options|pre-?approved for/' ),
		'broker'        => array( 3, '/business broker|(selling|sell) your (business|company|[a-z]+ (business|company))|private equity|acquir(e|ing) your (business|company)|franchise development|franchising/' ),
		'optout'        => array( 3, '/unsubscribe|opt[ -]?out|reply (with )?["\']?(stop|no|remove|unsubscribe)|not interested\?|remove you from|don\'t want to hear from/' ),
		'reviews'       => array( 3, '/google (business|maps|my business) (profile|listing|page)|(get|more) (5[- ]star |google )?reviews (for|on)|review (management|generation)|reputation management/' ),
		'marketing'     => array( 3, '/(digital|social media|online|email|internet) marketing|marketing (agency|services|campaign|strategy|team)|\bppc\b|pay[- ]per[- ]click|facebook ads|google ads/' ),
		'growth-claims' => array( 3, '/boost your (sales|traffic|revenue|business|online)|increase (your )?(website |online )?(traffic|sales|revenue|visibility)|grow your business|scale your/' ),
		'ai-pitch'      => array( 3, '/ai (chatbot|receptionist|agent|assistant|voice|answering)|chat ?bot for your/' ),
		'junk'          => array( 3, '/\b(crypto|bitcoin|casinos?|kasyno|viagra|cialis|porn|forex|binary options?|proxies|escort)\b/' ),

		// Weak: common in pitches, possible in a real message, so never enough alone.
		'came-across'   => array( 2, '/(came|stumbled) across your|found your (website|site|business|company|listing)|was (looking at|on|checking out|browsing) your (website|site)|visited your (website|site)/' ),
		'your-website'  => array( 2, '/your (website|site|web ?site|online presence)\b/' ),
		'noticed'       => array( 2, '/i noticed (that )?(your|you)|i see (that )?your (website|site|business)/' ),
		'we-help'       => array( 2, '/(we|our (agency|company|team|firm)) (help|specialize|work with|offer|provide)s? (businesses|companies|contractors|small businesses|local businesses|[a-z]+ (businesses|companies|owners))/' ),
		'pitch-words'   => array( 2, '/partnership|collaborat|quick question|would you be (interested|open)|interested in (learning|hearing|a (quick|free))|schedule a (quick |short )?(call|chat|meeting|demo)|15[- ]minute|book a (call|demo)/' ),
		'product-pitch' => array( 2, '/our new .{0,40}(just )?(released|launched)|discover our|check out our|\d+% off|promo code|limited[- ]time offer/' ),
		'free-offer'    => array( 2, '/free (audit|analysis|report|trial|demo|consultation for you|mockup|sample|video)/' ),
		'price-pitch'   => array( 2, '/per month|\/ ?mo(nth)?\b|affordable (price|rates|packages)|pricing (plans|packages)|\$\d+ ?(\/|per) ?(hour|hr|month)/' ),
		'cold-greeting' => array( 2, '/business owners?|dear (business )?owner|hi there,? i|hello sir|dear sir|dear (team|admin|webmaster)/' ),
	);

	return (array) apply_filters( 'cozmic_core_gf_pitch_rules', $rules );
}

/**
 * Score one message.
 *
 * @param string $message The visitor's message.
 * @param string $email   The address they gave, if any.
 * @return array{score: int, signals: list<string>}
 */
function cozmic_core_gf_pitch_score( string $message, string $email = '' ): array {
	$text    = ' ' . strtolower( (string) preg_replace( '/\s+/', ' ', $message ) ) . ' ';
	$score   = 0;
	$signals = array();

	foreach ( cozmic_core_gf_pitch_rules() as $name => $rule ) {
		if ( preg_match( $rule[1], $text ) ) {
			$score    += (int) $rule[0];
			$signals[] = (string) $name;
		}
	}

	// Links to somewhere other than this site, one point each, at most three.
	// A customer sometimes links a photo or a video of the fault, so links alone
	// never reach the threshold.
	$host  = preg_replace( '/^www\./i', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$links = array();
	if ( preg_match_all( '~\b(?:https?://|www\.)([^\s<>"\'\]\[/]+)~i', $message, $m ) ) {
		foreach ( $m[1] as $domain ) {
			$links[ strtolower( (string) preg_replace( '/^www\./i', '', $domain ) ) ] = true;
		}
	}
	if ( preg_match_all( '~(?<![@\w./-])([a-z0-9-]+\.(?:com|net|org|io|co|xyz|ru|info|biz|online|site|top|cc|eu|pl|shop))\b(?![@\w-])~i', $message, $m ) ) {
		foreach ( $m[1] as $domain ) {
			$links[ strtolower( $domain ) ] = true;
		}
	}
	unset( $links[ strtolower( (string) $host ) ] );
	if ( $links ) {
		$score    += min( 3, count( $links ) );
		$signals[] = 'links:' . count( $links );
	}

	// Nobody asking for a quote types HTML or forum markup into a contact form.
	if ( preg_match( '~<a\s+href|\[url=~i', $message ) ) {
		$score    += 4;
		$signals[] = 'link-markup';
	}

	// The sites are English-language; most link spam is not.
	if ( preg_match( '/[\p{Cyrillic}\p{Greek}\p{Armenian}\p{Georgian}\p{Hebrew}\p{Arabic}\p{Devanagari}\p{Bengali}\p{Thai}\p{Han}\p{Hangul}]/u', $message ) ) {
		$score    += 3;
		$signals[] = 'script';
	}

	if ( strlen( $message ) > 1200 ) {
		$score    += 1;
		$signals[] = 'long';
	}

	if ( preg_match( '/\.(ru|xyz|top|online|site|click|shop|info|biz|store|icu)$/', strtolower( trim( $email ) ) ) ) {
		$score    += 2;
		$signals[] = 'email-domain';
	}

	return array(
		'score'   => $score,
		'signals' => $signals,
	);
}

/**
 * Mark a submission as spam when its message reads as a pitch.
 *
 * Only the form's paragraph fields are scored (that is where a pitch goes),
 * so a form without one, such as a newsletter sign-up, is left alone.
 *
 * @param bool                 $is_spam Whether an earlier check already said spam.
 * @param array<string, mixed> $form    The form.
 * @param array<string, mixed> $entry   The submission.
 * @return bool
 */
function cozmic_core_gf_pitch_check( $is_spam, $form, $entry ) {
	if ( $is_spam || ! is_array( $form ) || ! is_array( $entry ) || empty( $form['fields'] ) ) {
		return $is_spam;
	}

	$form_id = isset( $form['id'] ) ? (int) $form['id'] : 0;

	if ( ! apply_filters( 'cozmic_core_gf_pitch_filter', true, $form_id ) ) {
		return $is_spam;
	}

	$message = array();
	$email   = '';

	foreach ( $form['fields'] as $field ) {
		$type = is_object( $field ) && method_exists( $field, 'get_input_type' ) ? $field->get_input_type() : '';

		// Never hold back a payment.
		if ( in_array( $type, array( 'product', 'total', 'creditcard', 'stripe_creditcard', 'square_creditcard' ), true ) ) {
			return $is_spam;
		}

		if ( in_array( $type, array( 'textarea', 'post_content' ), true ) ) {
			$message[] = (string) rgar( $entry, (string) $field->id );
		} elseif ( 'email' === $type && '' === $email ) {
			$email = (string) rgar( $entry, (string) $field->id );
		}
	}

	$message = trim( implode( "\n", $message ) );
	if ( '' === $message ) {
		return $is_spam;
	}

	$result    = cozmic_core_gf_pitch_score( $message, $email );
	$threshold = (int) apply_filters( 'cozmic_core_gf_pitch_threshold', 4, $form_id );

	if ( $result['score'] < $threshold ) {
		return $is_spam;
	}

	if ( method_exists( 'GFCommon', 'set_spam_filter' ) ) {
		GFCommon::set_spam_filter(
			$form_id,
			__( 'Cozmic Core sales-pitch filter', 'cozmic-core' ),
			sprintf(
				/* translators: 1: score, 2: comma-separated signal names. */
				__( 'Reads like a sales pitch (score %1$d: %2$s). Use "Not spam" if it is a real enquiry.', 'cozmic-core' ),
				$result['score'],
				implode( ', ', $result['signals'] )
			)
		);
	}

	return true;
}
add_filter( 'gform_entry_is_spam', 'cozmic_core_gf_pitch_check', 10, 3 );
