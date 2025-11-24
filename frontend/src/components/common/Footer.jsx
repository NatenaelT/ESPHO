import React from 'react';
import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';

const Footer = () => {
  const { t } = useTranslation();
  const currentYear = new Date().getFullYear();

  return (
    <footer className="bg-gray-900 text-white">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div className="grid grid-cols-1 md:grid-cols-4 gap-8">
          {/* About */}
          <div>
            <img 
              src="/espho-logo.jpg" 
              alt="ESPHO Logo" 
              className="h-8 w-auto mb-4"
            />
            <h3 className="text-lg font-semibold mb-4">ESPHO</h3>
            <p className="text-gray-400 text-sm">
              {t('home.hero_subtitle')}
            </p>
          </div>

          {/* Quick Links */}
          <div>
            <h3 className="text-lg font-semibold mb-4">{t('nav.home')}</h3>
            <ul className="space-y-2 text-sm">
              <li>
                <Link to="/about" className="text-gray-400 hover:text-white transition">
                  {t('nav.about')}
                </Link>
              </li>
              <li>
                <Link to="/events" className="text-gray-400 hover:text-white transition">
                  {t('nav.events')}
                </Link>
              </li>
              <li>
                <Link to="/publications" className="text-gray-400 hover:text-white transition">
                  {t('nav.publications')}
                </Link>
              </li>
            </ul>
          </div>

          {/* Resources */}
          <div>
            <h3 className="text-lg font-semibold mb-4">Resources</h3>
            <ul className="space-y-2 text-sm">
              <li>
                <Link to="/knowledge-hub" className="text-gray-400 hover:text-white transition">
                  {t('nav.knowledge_hub')}
                </Link>
              </li>
              <li>
                <Link to="/membership" className="text-gray-400 hover:text-white transition">
                  Membership
                </Link>
              </li>
              <li>
                <Link to="/donate" className="text-gray-400 hover:text-white transition">
                  Donate
                </Link>
              </li>
            </ul>
          </div>

          {/* Contact */}
          <div>
            <h3 className="text-lg font-semibold mb-4">{t('nav.contact')}</h3>
            <ul className="space-y-2 text-sm text-gray-400">
              <li>Addis Ababa, Ethiopia</li>
              <li>info@espho.org</li>
              <li>+251 XX XXX XXXX</li>
            </ul>
          </div>
        </div>

        <div className="border-t border-gray-800 mt-8 pt-8 text-center text-sm text-gray-400">
          <p>&copy; {currentYear} Ethiopian Society of Pediatric Hemato-Oncologists. All rights reserved.</p>
        </div>
      </div>
    </footer>
  );
};

export default Footer;