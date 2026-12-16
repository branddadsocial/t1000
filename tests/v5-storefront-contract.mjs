import fs from 'node:fs';
import path from 'node:path';
import { pages, wrap, writeFixtures } from './v5-storefront-render.mjs';

const lib = fs.readFileSync( 'deploy/bds-v5-storefront-lib.php', 'utf8' );
const coMu = fs.readFileSync( 'deploy/bds-v5-co-storefront-mu.php', 'utf8' );
const htMu = fs.readFileSync( 'deploy/bds-v5-hosttech-storefront-mu.php', 'utf8' );
const css = fs.readFileSync( 'deploy/v5-storefronts/family.css', 'utf8' );
const allPhp = lib + coMu + htMu;
const html = pages.map( ( p ) => wrap( p ) ).join( '\n' );
const coHtml = pages.filter( ( p ) => p.brand === 'co' ).map( ( p ) => wrap( p ) ).join( '\n' );
const htHtml = pages.filter( ( p ) => p.brand === 'ht' ).map( ( p ) => wrap( p ) ).join( '\n' );

const locked = [
  'catalog 0.4.0',
  'launch 0.5.26',
  'featured 0.2.54',
  'look-lock 0.1.49',
  'menu chrome 1.0.21',
  'revenue 0.2.60',
  'jap 0.3.2-hard',
];

const forbiddenGreen = [ '#25d366', '#25D366', '#128c7e', '#075e54', '#00a884' ];
const secrets = [ 'sk_live', 'BDS_JAP_API_KEY', 'OPENAI_API_KEY', 'password=', 'BEGIN RSA' ];
const makeIds = [ '5078294', '5078295', '5083537', '5083538', '1717130' ];

const checks = [];

function ok( name, pass, detail = '' ) {
  checks.push( { name, pass: Boolean( pass ), detail } );
}

ok( 'lib version pinned', /BDS_V5_STOREFRONT_LIB', '0\.1\.4'/.test( lib ) );
ok( 'co mu version pinned', /BDS_V5_CO_STOREFRONT_VER', '0\.1\.4'/.test( coMu ) );
ok( 'ht mu version pinned', /BDS_V5_HT_STOREFRONT_VER', '0\.1\.4'/.test( htMu ) );
ok( 'CRLF strip on host', lib.includes( '[\\r\\n\\x00\\t]' ) );
ok( 'Social host listed as no-op', lib.includes( "'branddad.social'" ) && lib.includes( 'bds_v5_is_social_or_directory' ) );
ok( 'Directory host listed as no-op', lib.includes( "'directory.branddad.social'" ) );
ok( 'go.branddad.social no-op', lib.includes( "'go.branddad.social'" ) );
ok( 'staging.branddad.social not a Co host', ! /bds_v5_is_co_host[\s\S]*staging\.branddad\.social/.test( lib ) );
ok( 'fail closed without staging flag', lib.includes( 'BDS_V5_STOREFRONT_STAGING' ) && lib.includes( 'bds_v5_is_staging_host' ) );
ok( 'noindex default', lib.includes( "header( 'X-Robots-Tag: noindex, nofollow'" ) && html.includes( 'noindex,nofollow' ) );
ok( 'skips wp-login', lib.includes( 'wp-login.php' ) );
ok( 'skips admin/ajax/cron/rest', lib.includes( 'is_admin' ) && lib.includes( 'REST_REQUEST' ) );
ok( 'path traversal blocked', lib.includes( "strpos( $rel, '..' )" ) && lib.includes( 'realpath' ) );
ok( 'svg lockups allowed from logos/', lib.includes( '.(html|css|js|svg)' ) && lib.includes( 'logos/co-lockup.svg' ) );
ok( 'Co accent from live B-mark', css.includes( '--accent: #1D8DFE' ) && css.includes( '--hero: #001C44' ) && css.includes( '--btn: #001C44' ) );
ok( 'HostTech accent from live SVG', css.includes( '--accent: #1E6BFF' ) && css.includes( '--hero: #0A2540' ) && css.includes( '#3B9EFF' ) );
ok( 'storefront chrome is not Directory #0668d8', ! css.includes( '--blue: #0668d8' ) && ! css.includes( '--hero: #071a33' ) );
ok( 'does not use launch #0878ed as a primary', ! /--[a-z-]+:\s*#0878ed/.test( css ) && ! html.includes( 'background:#0878ed' ) );
ok( 'Co theme-color is logo navy', coHtml.includes( 'theme-color" content="#001C44"' ) && coHtml.includes( 'aria-label="BrandDad.co"' ) );
ok( 'HostTech theme-color is mark blue', htHtml.includes( 'theme-color" content="#1E6BFF"' ) && htHtml.includes( 'aria-label="HostTech"' ) );
ok( 'Hub CSS copied and stays Directory #0668d8', css.includes( '.bds-hub' ) && css.includes( 'min-height: 44px' ) && css.includes( 'background: #0668d8' ) && html.includes( 'id="bds-hub-dashboard"' ) );
ok( 'Co hero is full-bleed studio with B-mark', coHtml.includes( 'bds-v5-hero-mark' ) && css.includes( 'box-shadow: inset 10px 0 0 #1D8DFE' ) && css.includes( 'font-size: clamp(46px, 7.4vw, 86px)' ) );
ok( 'HostTech hero is light split with price panel', htHtml.includes( 'bds-v5-hero-panel' ) && css.includes( 'background: #f3f7ff' ) && css.includes( 'linear-gradient(160deg, #1E6BFF' ) );
ok( 'button radii differ Co square vs HT pill', css.includes( '.bds-v5--co .bds-v5-btn' ) && css.includes( 'border-radius: 4px' ) && css.includes( '.bds-v5--ht .bds-v5-btn' ) && css.includes( 'border-radius: 999px' ) );
ok( 'not the shared 28px rounded hero as identity', css.includes( '--radius-hero: 0px' ) );
ok( 'Co motto', coHtml.includes( 'Your Website. Your Business. Your Opportunity.' ) );
ok( 'Co H1', coHtml.includes( 'Your next website. Built for you.' ) );
ok( 'Co Get My Website', coHtml.includes( 'Get My Website' ) );
ok( 'Co $0 not total', coHtml.includes( 'not a $0 total' ) || coHtml.includes( 'This is not a $0 total' ) );
ok( 'legacy Co prices not sold', /not the old \$199\/\$399\/\$699/.test( coHtml ) && /legacy and are not offered here/.test( coHtml ) && ! /From \$199/.test( coHtml ) );
ok( 'HostTech H1', htHtml.includes( 'Give your website a reliable home.' ) );
ok( 'HostTech live monthly', htHtml.includes( '$9.99' ) && htHtml.includes( '$14.99' ) && htHtml.includes( '$19.99' ) && htHtml.includes( '$29.99' ) );
ok( 'HostTech yearly is V5 owner-stated', htHtml.includes( '<td>$99</td>' ) && htHtml.includes( '<td>$149</td>' ) && htHtml.includes( '<td>$199</td>' ) && htHtml.includes( '<td>$299</td>' ) && htHtml.includes( 'owner-stated' ) );
ok( 'HostTech yearly is display not a live Woo SKU claim', htHtml.includes( 'not listed on the live product pages' ) && ! htHtml.includes( 'Pending catalog' ) );
ok( 'Co hosting from monthly or yearly', coHtml.includes( '$9.99/month or $99/year' ) );
ok( 'HostTech leftover theme nav CSS hide', css.includes( '.bds-v5--ht #htSiteNav' ) && css.includes( 'nav.ht-site-nav' ) && /nav\.ht-site-nav\s*\{[^}]*display:\s*none/.test( css ) );
ok( 'family.js removes leftover HostTech theme nav', html.includes( '#htSiteNav, nav.ht-site-nav' ) && html.includes( 'removeChild' ) );
ok( 'HostTech hides Co panel', htHtml.includes( 'Need-a-website and Social/Directory promo panels stay hidden' ) && ! htHtml.includes( 'Get a Website' ) );
ok( 'Co footer has no Social promo CTA', ! coHtml.includes( 'https://branddad.social' ) && ! coHtml.includes( 'https://directory.branddad.social' ) && ! coHtml.includes( 'https://hosttech.net' ) );
ok( 'no fake domain results', html.includes( "We couldn't check availability right now" ) );
ok( 'no Complete Order live charge', html.includes( 'Complete Order withheld' ) || html.includes( 'Complete Order is withheld' ) );
ok( 'does not ask no-website hosting question', coHtml.includes( 'does not ask a no-website customer whether they need hosting' ) );
ok( 'news quota not generalized to 30', coHtml.includes( '90-article' ) || coHtml.includes( '90 articles' ) );
ok( 'design examples labeled', coHtml.includes( 'not a live client site' ) || coHtml.includes( 'not live client sites' ) );
ok( 'locked plugins named not overwritten', locked.every( ( n ) => allPhp.includes( n ) ) );
ok( 'no WhatsApp green', forbiddenGreen.every( ( g ) => ! css.includes( g ) && ! html.includes( g ) && ! allPhp.includes( g ) ) );
ok( 'no secrets', secrets.every( ( s ) => ! allPhp.includes( s ) && ! html.includes( s ) ) );
ok( 'does not re-enable Make IDs', makeIds.every( ( id ) => ! allPhp.includes( id ) && ! html.includes( id ) ) );
ok( 'gift cards not promoted on Co/HostTech', ! /gift card/i.test( html ) );
ok( 'page count 18 fixtures', pages.length === 18 );

const dest = writeFixtures( 'tests/fixtures/v5' );
ok( 'fixtures written', dest.length === pages.length && dest.every( ( f ) => fs.existsSync( f ) ) );

const failed = checks.filter( ( c ) => ! c.pass );
for ( const c of checks ) {
  console.log( `${c.pass ? 'ok' : 'FAIL'}  ${c.name}${c.detail ? ' — ' + c.detail : ''}` );
}
if ( failed.length ) {
  console.error( `\n${failed.length} failed` );
  process.exit( 1 );
}
console.log( `\n${checks.length} passed` );
console.log( 'fixtures', path.resolve( 'tests/fixtures/v5' ) );
