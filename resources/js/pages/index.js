import { initActivityLogPage } from './activity-log.js';
import { initAuthPage } from './auth.js';
import { initChatbotPage } from './chatbot.js';
import { initClientPage } from './client.js';
import { initDashboardPage } from './dashboard.js';
import { initManagerReportPage } from './manager-report.js';
import { initMomCreatePage, initMomEditPage } from './minutes-of-meeting-form.js';
import { initMomIndexPage } from './minutes-of-meeting-index.js';
import { initMomShowPage } from './minutes-of-meeting-show.js';
import { initProfileEditPage } from './profile-edit.js';
import { initProfileIndexPage } from './profile-index.js';
import { initProjectCreatePage } from './project-create.js';
import { initProjectEditPage } from './project-edit.js';
import { initProjectIndexPage } from './project-index.js';
import { initProjectShowPage } from './project-show.js';
import { initSettingsPage } from './settings.js';
import { initUserCreatePage } from './user-create.js';
import { initUserIndexPage } from './user-index.js';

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
