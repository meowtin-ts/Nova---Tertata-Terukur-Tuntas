import { initActivityLogPage } from './activity-log/index.js';
import { initAuthPage } from './auth/index.js';
import { initChatbotPage } from './chatbot/index.js';
import { initClientPage } from './client/index.js';
import { initDashboardPage } from './dashboard/index.js';
import { initManagerReportPage } from './manager-report/index.js';
import { initMomCreatePage, initMomEditPage } from './minutes-of-meeting/form.js';
import { initMomIndexPage } from './minutes-of-meeting/index.js';
import { initMomShowPage } from './minutes-of-meeting/show.js';
import { initProfileEditPage } from './profile/edit.js';
import { initProfileIndexPage } from './profile/index.js';
import { initProjectCreatePage } from './project/create.js';
import { initProjectEditPage } from './project/edit.js';
import { initProjectIndexPage } from './project/index.js';
import { initProjectShowPage } from './project/show.js';
import { initSettingsPage } from './settings/index.js';
import { initUserCreatePage } from './user-management/create.js';
import { initUserIndexPage } from './user-management/index.js';

window.__novaPageHandlers = Object.assign(window.__novaPageHandlers || {}, {
    'activity-log-index': initActivityLogPage,
    'auth': initAuthPage,
    'chatbot-index': initChatbotPage,
    'client-index': initClientPage,
    'dashboard-index': initDashboardPage,
    'manager-report-index': initManagerReportPage,
    'mom-create': initMomCreatePage,
    'mom-edit': initMomEditPage,
    'mom-index': initMomIndexPage,
    'mom-show': initMomShowPage,
    'profile-edit': initProfileEditPage,
    'profile-index': initProfileIndexPage,
    'project-create': initProjectCreatePage,
    'project-edit': initProjectEditPage,
    'project-index': initProjectIndexPage,
    'project-show': initProjectShowPage,
    'settings-index': initSettingsPage,
    'user-create': initUserCreatePage,
    'user-index': initUserIndexPage,
});
