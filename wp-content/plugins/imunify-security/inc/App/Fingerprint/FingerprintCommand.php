<?php
/**
 * Copyright (с) Cloud Linux GmbH & Cloud Linux Software, Inc 2010-2026 All Rights Reserved
 *
 * Licensed under CLOUD LINUX LICENSE AGREEMENT
 * https://www.cloudlinux.com/legal/
 */

namespace CloudLinux\Imunify\App\Fingerprint;

/**
 * The `wp imunify-security fingerprint` command.
 *
 * @since 4.2.0
 */
class FingerprintCommand {

	const BEGIN_MARKER = '-----BEGIN IMUNIFY SECURITY FINGERPRINT-----';

	const END_MARKER = '-----END IMUNIFY SECURITY FINGERPRINT-----';

	/**
	 * Builds the snapshot from the salt.
	 *
	 * @var callable
	 */
	private $snapshotFactory;

	/**
	 * Standard input; null for the process's own.
	 *
	 * @var resource|false|null
	 */
	private $stdin;

	/**
	 * Writes the output.
	 *
	 * @var callable
	 */
	private $writer;

	/**
	 * Reports an error and stops with a non-zero exit code.
	 *
	 * @var callable
	 */
	private $fail;

	/**
	 * Whether a stream is a terminal.
	 *
	 * @var callable
	 */
	private $isTerminal;

	/**
	 * Reads the salt from standard input.
	 *
	 * @var callable
	 */
	private $saltReader;

	/**
	 * Constructor; WP-CLI calls it with no arguments.
	 *
	 * @param callable|null       $snapshotFactory Builds the snapshot from the salt.
	 * @param resource|false|null $stdin           Standard input.
	 * @param callable|null       $writer          Writes the output.
	 * @param callable|null       $fail            Reports an error and stops; WP_CLI::error() by default.
	 * @param callable|null       $isTerminal      Whether a stream is a terminal.
	 * @param callable|null       $saltReader      Reads the salt from standard input; SaltReader::read() by default.
	 */
	public function __construct( $snapshotFactory = null, $stdin = null, $writer = null, $fail = null, $isTerminal = null, $saltReader = null ) {
		$this->snapshotFactory = $snapshotFactory ? $snapshotFactory : array( WordPressSnapshot::class, 'build' );
		$this->stdin           = $stdin;
		$this->writer          = $writer ? $writer : array( __CLASS__, 'writeToStdout' );
		$this->fail            = $fail ? $fail : array( 'WP_CLI', 'error' );
		$this->isTerminal      = $isTerminal ? $isTerminal : array( __CLASS__, 'isTerminal' );
		$this->saltReader      = $saltReader ? $saltReader : array( SaltReader::class, 'read' );
	}

	/**
	 * Print the privileged state of the site as JSON between two marker lines.
	 *
	 * Reads the per-install salt from standard input. The salt is used only
	 * in memory, to hash email addresses; it is never stored or printed.
	 *
	 * ## EXAMPLES
	 *
	 *     printf '%s' "$SALT" | wp imunify-security fingerprint
	 *
	 * @param array $args      Positional arguments.
	 * @param array $assocArgs Named arguments.
	 *
	 * @return void
	 */
	public function __invoke( $args, $assocArgs ) {
		$stdin = null === $this->stdin ? self::processStdin() : $this->stdin;
		if ( call_user_func( $this->isTerminal, $stdin ) ) {
			call_user_func( $this->fail, 'Standard input is a terminal. Pipe the per-install salt to the command.' );
			return;
		}

		try {
			$salt = call_user_func( $this->saltReader, $stdin );
		} catch ( \InvalidArgumentException $e ) {
			call_user_func( $this->fail, $e->getMessage() );
			return;
		} catch ( \Exception $e ) {
			call_user_func( $this->fail, 'Could not read the salt: ' . $e->getMessage() );
			return;
		} catch ( \Throwable $e ) {
			call_user_func( $this->fail, 'Could not read the salt: ' . $e->getMessage() );
			return;
		}

		try {
			$snapshot = call_user_func( $this->snapshotFactory, $salt );
		} catch ( \Exception $e ) {
			call_user_func( $this->fail, 'Could not build the fingerprint: ' . $e->getMessage() );
			return;
		} catch ( \Throwable $e ) {
			call_user_func( $this->fail, 'Could not build the fingerprint: ' . $e->getMessage() );
			return;
		}

		$json = wp_json_encode( $snapshot, JSON_UNESCAPED_SLASHES );
		if ( false === $json ) {
			call_user_func( $this->fail, 'Could not encode the fingerprint as JSON.' );
			return;
		}

		call_user_func( $this->writer, "\n" . self::BEGIN_MARKER . "\n" . $json . "\n" . self::END_MARKER . "\n" );
	}

	/**
	 * Write straight to STDOUT: output buffers opened by plugins and `--quiet` must not swallow it.
	 *
	 * @param string $text Output.
	 *
	 * @return void
	 */
	public static function writeToStdout( $text ) {
		fwrite( STDOUT, $text );
	}

	/**
	 * Standard input of the process.
	 *
	 * @return resource|false
	 */
	private static function processStdin() {
		return defined( 'STDIN' ) ? STDIN : fopen( 'php://stdin', 'r' );
	}

	/**
	 * Whether the stream is a terminal, where reading would wait for typing.
	 *
	 * @param resource|false $stream Stream.
	 *
	 * @return bool
	 */
	public static function isTerminal( $stream ) {
		if ( ! is_resource( $stream ) ) {
			return false;
		}
		if ( function_exists( 'stream_isatty' ) ) {
			return stream_isatty( $stream ); // phpcs:ignore PHPCompatibility.FunctionUse.NewFunctions.stream_isattyFound -- guarded by function_exists().
		}

		return function_exists( 'posix_isatty' ) && posix_isatty( $stream );
	}
}
