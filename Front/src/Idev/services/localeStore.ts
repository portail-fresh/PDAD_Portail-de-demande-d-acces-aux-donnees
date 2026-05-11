let currentLang = 'fr';

if (typeof window !== "undefined") {
  currentLang = localStorage.getItem('lng') || 'fr';
}

export const getLang = () => currentLang;

export const setLang = (lang: string) => {
  currentLang = lang;
  if (typeof window !== "undefined") {
    localStorage.setItem('lng', lang);
  }
};
