import React from 'react';
import { useTranslation } from 'react-i18next';
import { GlobeAltIcon } from '@heroicons/react/24/outline';

const LanguageSwitcher = () => {
  const { i18n } = useTranslation();

  const toggleLanguage = () => {
    const newLang = i18n.language === 'en' ? 'am' : 'en';
    i18n.changeLanguage(newLang);
    localStorage.setItem('language', newLang);
  };

  return (
    <button
      onClick={toggleLanguage}
      className="flex items-center space-x-2 px-3 py-2 text-sm font-medium text-gray-700 hover:text-primary transition"
      data-testid="language-switcher"
    >
      <GlobeAltIcon className="h-5 w-5" />
      <span>{i18n.language === 'en' ? 'አማ' : 'EN'}</span>
    </button>
  );
};

export default LanguageSwitcher;