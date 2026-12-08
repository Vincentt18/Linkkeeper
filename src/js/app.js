import { initCommon } from './core.js';
import { initDashboard } from './dashboard.js';
import { initAdminTable, initAuthMotion, initLandingMotion, initSettingsTabs, initSharedCards } from './pages.js';

initCommon();
const linksNode = document.querySelector('[data-links]');
if (linksNode) initDashboard(linksNode);
initLandingMotion();
initAuthMotion();
initSettingsTabs();
initAdminTable();
initSharedCards();
