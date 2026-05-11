export const superadmin = 'ROLE_SUPERADMIN'
export const admin = 'ROLE_ADMIN'
export const resercher = 'ROLE_RESEARCHER'
export const operator = 'ROLE_OPERATOR'

export const authRole = {
  Admin: ['admin'],
  User: ['user'],
};

export const AUTH_USER = 'auth-user';
export const AUTH_CURRENT_USER = 'currentUser';
export const AUTH_TOKEN = 'session';
export const MAX_FILE_SIZE_MB = 10;
export const MAX_LENGHT_CKEDITOR = 2000;

export const ALLOWED_TYPES = [
  'image/jpeg', // JPG
  'image/png', // PNG
  'image/gif', // GIF
  'image/webp', // WEBP
  'image/avif', // AVIF
  'image/svg+xml', // SVG
  'application/pdf', // PDF
  'application/msword', // .doc
  'application/vnd.openxmlformats-officedocument.wordprocessingml.document', // .docx
  'text/plain',  // .txt
  'application/vnd.ms-excel', // .xls
  'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', // .xlsx
  'application/vnd.ms-excel.sheet.macroEnabled.12', //.xlsm
  'application/octet-stream', // ajouté pour compatibilité Excel
  'text/csv', // .csv standard
  'application/csv', // .csv parfois identifié ainsi
  'application/vnd.oasis.opendocument.text', // .odt
  'application/vnd.oasis.opendocument.spreadsheet', // .ods
  'application/vnd.ms-powerpoint', // .ppt
  'application/vnd.openxmlformats-officedocument.presentationml.presentation', // .pptx
  'application/vnd.ms-excel.sheet.macroEnabled.12', //.xlsm
];

export const personalDomains = [
  "gmail.com",
  "yahoo.com",
  "hotmail.com",
  "outlook.com",
  "live.com",
  "icloud.com",
  "orange.fr",
  "wanadoo.fr",
  "aol.com",
  "protonmail.com",
  "sfr.fr",
  "freemem.fr",
];

export const PUBLIC_ROUTES = [
  "/signin",
  "/signup",
  "/forget-password",
  "/reset-password",
  "/activation-account",
  "/signupsuccess",
  "/validate-email",
  "/termsOfUse",
  "/accessibility",
  "/legalNotice",
  "/privacyPolicy",
  /^\/cohortes\/\d+\/cohortesDetails$/,
  "/contact"
];

export const isPublicRoute = (pathname: string) => {
  return PUBLIC_ROUTES.some((route) => {
    if (route instanceof RegExp) {
      return route.test(pathname);
    }
    return route === pathname;
  });
};

export const ALLOWED_EXTENSIONS = [
  "jpg","jpeg","png","gif","webp","avif","svg",
  "pdf","doc","docx","txt",
  "xls","xlsx","xlsm","csv",
  "odt","ods","ppt","pptx"
];
