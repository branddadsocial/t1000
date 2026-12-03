import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(here, '..');
const source = fs.readFileSync(path.join(root, 'deploy', 'zzz-bds-frontend-polish-mu.php'), 'utf8');
let passed = 0;
const failures = [];

function check(condition, label) {
  if (condition) {
    passed += 1;
    console.log(`PASS: ${label}`);
  } else {
    failures.push(label);
    console.error(`FAIL: ${label}`);
  }
}

check(source.includes("Version: 1.1.4"), 'plugin version is 1.1.4');
check(source.includes("BDS_FRONTEND_POLISH_VERSION', '1.1.4"), 'runtime version matches header');
check(source.includes('3-1-1.webp'), 'approved BrandDad logo is used on the Health Check header');
check(source.includes("home_url( '/wp-content/uploads/8.png' )"), 'Directory headers reuse the approved B mark');
check(source.includes('data-bds-directory-brand'), 'legacy Directory header images are normalized');
check(source.includes("img.removeAttribute('srcset')") && source.includes("img.removeAttribute('sizes')"), 'legacy responsive logo candidates cannot override the approved mark');
check(source.includes('.bdai-use-grid .bdai-price span{display:inline!important;width:auto!important;height:auto!important'), 'one-time price labels cannot inherit circular feature-icon styling');
check(source.includes('header .bdd-brand__name{display:block!important') && source.includes('header .bdd-header__actions{flex:0 0 auto!important'), 'mobile Directory header shows the full brand without crowding its controls');

const plansStart = source.indexOf('$plans = array(');
const plansEnd = source.indexOf('$studio = array(', plansStart);
const planBlock = source.slice(plansStart, plansEnd);
const visiblePlans = [...planBlock.matchAll(/array\( 'slug' =>/g)].length;
check(visiblePlans === 3, 'Services shows one recommended plan and two alternatives');
check(planBlock.includes("'primary' => true"), 'Business Essentials is marked as the primary plan');
check(planBlock.includes('1 business health summary'), 'health summary allowance is exact');
check(planBlock.includes('up to 10 social drafts'), 'social allowance is exact');
check(planBlock.includes('1 local SEO report'), 'local SEO allowance is exact');
check(planBlock.includes('up to 5 review-response drafts'), 'review response allowance is exact');
check(planBlock.includes('Card required. $29.99/month after 7 days unless canceled.'), 'card and renewal disclosure is visible');
check(source.includes('Browse all services'), 'full catalog remains reachable');
check(source.includes("home_url( '/shop/' )"), 'catalog link uses the existing shop');

check(source.includes('function bds_fp_social_trial_buffer('), 'trial normalization is present');
check(source.includes("'7 Days free trial'"), 'known WooCommerce free-trial suffix is matched');
check(source.includes("'7-day trial'"), 'known WooCommerce suffix has a corrected replacement');
check(!source.includes("if ( false !== strpos( $path, '/product/' ) )"), 'product pages are not excluded from correction');

check(source.includes('function bds_fp_directory_registration_progressive()'), 'progressive registration presentation is present');
check(source.includes("field.checkValidity"), 'step transition checks visible account fields');
check(source.includes('submit.hidden=true'), 'final submission stays hidden until profile details are shown');
check(source.includes('all original fields, validation') && source.includes('server-side account creation remain authoritative'), 'server-side registration contract is documented inline');
check(!source.includes('remove_action( \'atbdp_before_user_registration_submit\''), 'registration fields are not removed');

check(source.includes("strlen( $html ) > 8000000"), 'HTML transformations retain a size limit');
check(source.includes("wp_parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH )"), 'request paths use WordPress parsing');
check(source.includes("in_array( bds_fp_host(), array( 'branddad.social'"), 'Social host is allowlisted');
check(source.includes("in_array( bds_fp_host(), array( 'directory.branddad.social'"), 'Directory host is allowlisted');

console.log(`\n${passed} passed; ${failures.length} failed.`);
process.exit(failures.length ? 1 : 0);
