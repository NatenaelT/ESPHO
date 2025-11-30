import React from 'react';
import { useTranslation } from 'react-i18next';
import { 
  UserGroupIcon, 
  AcademicCapIcon, 
  HeartIcon,
  GlobeAltIcon,
  LightBulbIcon,
  ShieldCheckIcon
} from '@heroicons/react/24/outline';

const AboutPage = () => {
  const { t, i18n } = useTranslation();
  const isAmharic = i18n.language === 'am';

  const values = [
    {
      icon: HeartIcon,
      title: isAmharic ? 'ርህራሄ' : 'Compassion',
      description: isAmharic 
        ? 'ለህጻናት እና ለቤተሰቦቻቸው ርህራሄ እና ክብር ያለው እንክብካቤ መስጠት'
        : 'Providing compassionate and dignified care to children and their families'
    },
    {
      icon: AcademicCapIcon,
      title: isAmharic ? 'ብልጽግና' : 'Excellence',
      description: isAmharic
        ? 'በህክምና እንክብካቤ እና ምርምር ውስጥ ከፍተኛ ደረጃዎችን መጠበቅ'
        : 'Maintaining the highest standards in medical care and research'
    },
    {
      icon: UserGroupIcon,
      title: isAmharic ? 'ትብብር' : 'Collaboration',
      description: isAmharic
        ? 'ከጤና ባለሙያዎች እና ተቋማት ጋር በመተባበር መስራት'
        : 'Working together with healthcare professionals and institutions'
    },
    {
      icon: LightBulbIcon,
      title: isAmharic ? 'ፈጠራ' : 'Innovation',
      description: isAmharic
        ? 'ህክምናን ለማሻሻል አዳዲስ አቀራረቦችን መቀበል'
        : 'Embracing new approaches to improve treatment outcomes'
    },
    {
      icon: GlobeAltIcon,
      title: isAmharic ? 'ተደራሽነት' : 'Accessibility',
      description: isAmharic
        ? 'ሁሉም ህጻናት ጥራት ያለው እንክብካቤ እንዲያገኙ ማረጋገጥ'
        : 'Ensuring all children have access to quality care'
    },
    {
      icon: ShieldCheckIcon,
      title: isAmharic ? 'ታማኝነት' : 'Integrity',
      description: isAmharic
        ? 'በሙያዊ ሥነ-ምግባር እና ታማኝነት አስተያየት መስጠት'
        : 'Operating with professional ethics and integrity'
    }
  ];

  const team = [
    {
      name: 'Dr. Amare Tesfaye',
      role: isAmharic ? 'ፕሬዚዳንት' : 'President',
      image: 'https://images.unsplash.com/photo-1559839734-2b71ea197ec2?w=400',
      bio: isAmharic 
        ? 'በህጻናት ሄማቶ-ኦንኮሎጂ ውስጥ ከ15 ዓመታት በላይ ልምድ'
        : 'Over 15 years of experience in pediatric hemato-oncology'
    },
    {
      name: 'Dr. Meron Bekele',
      role: isAmharic ? 'ምክትል ፕሬዚዳንት' : 'Vice President',
      image: 'https://images.unsplash.com/photo-1594824476967-48c8b964273f?w=400',
      bio: isAmharic
        ? 'በህጻናት ካንሰር ምርምር ላይ ያተኮረ'
        : 'Specialized in pediatric cancer research'
    },
    {
      name: 'Dr. Samuel Tadesse',
      role: isAmharic ? 'ፀሃፊ' : 'Secretary',
      image: 'https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?w=400',
      bio: isAmharic
        ? 'በክሊኒካዊ ፕሮቶኮል እድገት ውስጥ ባለሙያ'
        : 'Expert in clinical protocol development'
    }
  ];

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Hero Section */}
      <div className="bg-gradient-to-r from-blue-600 to-purple-600 text-white py-12 sm:py-16 lg:py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <h1 className="text-3xl sm:text-4xl lg:text-5xl font-bold mb-4 sm:mb-6">
            {isAmharic ? 'ስለ ESPHO' : 'About ESPHO'}
          </h1>
          <p className="text-base sm:text-lg lg:text-xl max-w-3xl">
            {isAmharic
              ? 'የኢትዮጵያ የህጻናት ሄማቶ-ኦንኮሎጂስቶች ማህበር በኢትዮጵያ ውስጥ የህጻናት ካንሰር እንክብካቤን ለማሻሻል እና ለማሻሻል የተሰጠ'
              : 'The Ethiopian Society of Pediatric Hemato-Oncologists is dedicated to advancing and improving pediatric cancer care in Ethiopia'}
          </p>
        </div>
      </div>

      {/* Mission & Vision */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <div className="grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-8">
          <div className="bg-white rounded-lg shadow-lg p-6 sm:p-8">
            <h2 className="text-2xl sm:text-3xl font-bold mb-4 text-blue-600">
              {isAmharic ? 'ተልእኮአችን' : 'Our Mission'}
            </h2>
            <p className="text-sm sm:text-base text-gray-700 leading-relaxed">
              {isAmharic
                ? 'በኢትዮጵያ ውስጥ በህጻናት ሄማቶሎጂ እና ኦንኮሎጂ ውስጥ ምርጥ የህክምና እንክብካቤ፣ ትምህርት እና ምርምር ማስተዋወቅ። ማህበረሰብ የጤና ባለሙያዎች በህጻናት የደም እና ካንሰር በሽታዎች ላይ ያተኮረ የእውቀት መስክ፣ ክህሎቶች እና አርቆ አስተዋይነትን ማካፈል።'
                : 'To promote excellence in clinical care, education, and research in pediatric hematology and oncology in Ethiopia. We foster a community of healthcare professionals dedicated to sharing knowledge, skills, and best practices in pediatric blood and cancer disorders.'}
            </p>
          </div>
          <div className="bg-white rounded-lg shadow-lg p-6 sm:p-8">
            <h2 className="text-2xl sm:text-3xl font-bold mb-4 text-purple-600">
              {isAmharic ? 'ራዕያችን' : 'Our Vision'}
            </h2>
            <p className="text-sm sm:text-base text-gray-700 leading-relaxed">
              {isAmharic
                ? 'የደም ካንሰር ያለባቸው ሁሉም የኢትዮጵያ ህጻናት ጥራት ያለው ህክምና እና እንክብካቤ የሚያገኙበት አገር። በህጻናት ሄማቶ-ኦንኮሎጂ ውስጥ ክልላዊ መሪ ሆነን መገንባት እና ለአህጉራዊ እና ዓለም አቀፍ የመጀመሪያ መንገዶች አስተዋጽኦ ማድረግ።'
                : 'A future where every Ethiopian child with blood cancer receives world-class treatment and care. To build regional leadership in pediatric hemato-oncology and contribute to continental and global best practices.'}
            </p>
          </div>
        </div>
      </div>

      {/* Our Values */}
      <div className="bg-white py-12 sm:py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <h2 className="text-2xl sm:text-3xl lg:text-4xl font-bold text-center mb-8 sm:mb-12">
            {isAmharic ? 'እሴቶቻችን' : 'Our Values'}
          </h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
            {values.map((value, index) => {
              const Icon = value.icon;
              return (
                <div key={index} className="bg-gray-50 rounded-lg p-6 hover:shadow-lg transition-shadow">
                  <div className="flex items-center mb-4">
                    <div className="bg-blue-100 p-3 rounded-lg">
                      <Icon className="h-6 w-6 sm:h-8 sm:w-8 text-blue-600" />
                    </div>
                    <h3 className="text-lg sm:text-xl font-bold ml-3">{value.title}</h3>
                  </div>
                  <p className="text-sm sm:text-base text-gray-600">{value.description}</p>
                </div>
              );
            })}
          </div>
        </div>
      </div>

      {/* Leadership Team */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <h2 className="text-2xl sm:text-3xl lg:text-4xl font-bold text-center mb-8 sm:mb-12">
          {isAmharic ? 'የአመራር ቡድን' : 'Leadership Team'}
        </h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
          {team.map((member, index) => (
            <div key={index} className="bg-white rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition-shadow">
              <img 
                src={member.image} 
                alt={member.name}
                className="w-full h-48 sm:h-64 object-cover"
              />
              <div className="p-4 sm:p-6">
                <h3 className="text-lg sm:text-xl font-bold mb-1">{member.name}</h3>
                <p className="text-sm sm:text-base text-blue-600 font-semibold mb-2">{member.role}</p>
                <p className="text-sm text-gray-600">{member.bio}</p>
              </div>
            </div>
          ))}
        </div>
      </div>

      {/* Call to Action */}
      <div className="bg-gradient-to-r from-blue-600 to-purple-600 text-white py-12 sm:py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <h2 className="text-2xl sm:text-3xl lg:text-4xl font-bold mb-4 sm:mb-6">
            {isAmharic ? 'ይቀላቀሉን' : 'Join Us'}
          </h2>
          <p className="text-base sm:text-lg lg:text-xl mb-6 sm:mb-8 max-w-2xl mx-auto">
            {isAmharic
              ? 'በኢትዮጵያ ውስጥ የህጻናት ካንሰር እንክብካቤን የምንለውጥ የጤና ባለሙያዎች ማህበረሰብ አካል ይሁኑ'
              : 'Become part of a community of healthcare professionals transforming pediatric cancer care in Ethiopia'}
          </p>
          <button className="bg-white text-blue-600 px-6 sm:px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors text-sm sm:text-base">
            {isAmharic ? 'የአባልነት መረጃ' : 'Membership Information'}
          </button>
        </div>
      </div>
    </div>
  );
};

export default AboutPage;
