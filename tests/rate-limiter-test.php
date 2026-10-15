<?php

/**
 * Rate limiter: counting, refusal and the retry delay.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Security\Rate_Limiter;

defined( 'ABSPATH' ) || exit;

$account_genius_bucket = 'test_' . wp_generate_password( 6, false );

Rate_Limiter::reset_retry_after();

account_genius_check( Rate_Limiter::hit( $account_genius_bucket, 2, 60 ), 'the first hit passes' );
account_genius_check( Rate_Limiter::hit( $account_genius_bucket, 2, 60 ), 'hits up to the limit pass' );
account_genius_check( ! Rate_Limiter::hit( $account_genius_bucket, 2, 60 ), 'hits over the limit are refused' );
account_genius_check( Rate_Limiter::retry_after() > 0 && Rate_Limiter::retry_after() <= 60, 'a refusal sets the retry delay', Rate_Limiter::retry_after() );

Rate_Limiter::clear( $account_genius_bucket );
Rate_Limiter::reset_retry_after();

account_genius_check( Rate_Limiter::hit( $account_genius_bucket, 2, 60 ), 'clearing a bucket lets the client in again' );
account_genius_check( Rate_Limiter::hit_subject( $account_genius_bucket, 'someone@example.test', 1, 60 ), 'subject buckets count separately' );

Rate_Limiter::clear( $account_genius_bucket );
