/**
 * Playwright end-to-end tests.
 *
 * Runs against an existing WordPress site (for example a LocalWP site) using the
 * Google Chrome that is already installed, so no browser download is needed.
 *
 *   WCSSC_E2E_BASE_URL=http://example.local \
 *   WCSSC_E2E_USER=wcssc_e2e WCSSC_E2E_PASS=... \
 *   npm run test:e2e
 *
 * Or put the variables in tests/e2e/.env (see .env.example).
 * See tests/README.md for preparing the site.
 */
const fs = require( 'fs' );
const path = require( 'path' );
const { defineConfig } = require( '@playwright/test' );

// Local settings (git-ignored), see .env.example.
const envFile = path.join( __dirname, '.env' );
if ( fs.existsSync( envFile ) ) {
	process.loadEnvFile( envFile );
}

module.exports = defineConfig( {
	testDir: './specs',
	timeout: 60_000,
	fullyParallel: false,
	workers: 1,
	retries: 0,
	reporter: [ [ 'list' ] ],
	use: {
		baseURL: process.env.WCSSC_E2E_BASE_URL || 'http://localhost:8888',
		channel: process.env.WCSSC_E2E_CHANNEL || 'chrome',
		headless: process.env.WCSSC_E2E_HEADED ? false : true,
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
	},
} );
