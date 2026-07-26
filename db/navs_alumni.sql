-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jun 08, 2026 at 12:23 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `navs_alumni`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_ai_messages`
--

CREATE TABLE `admin_ai_messages` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `role` enum('user','assistant') COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_ai_messages`
--

INSERT INTO `admin_ai_messages` (`id`, `user_id`, `role`, `content`, `created_at`, `updated_at`) VALUES
(1, 3, 'user', 'How many alumni are registered?', '2026-05-25 12:58:38', '2026-05-25 12:58:38'),
(2, 3, 'assistant', 'According to the live system data, there is currently **1** registered alumnus. \n\nHere\'s a brief breakdown:\n* Total Alumni: 1\n* Alumni by Strand: STEM - 1\n* Recent Batches: Batch 2020 - 1\n\nThe single registered alumnus is from the STEM strand and belongs to Batch 2020.', '2026-05-25 12:58:41', '2026-05-25 12:58:41'),
(3, 3, 'user', 'Generate a Graduate Profile Template for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2026\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands\n- Batch year is 2026\n- Length: 2-4 paragraphs\n- formal and professional tone\n- Include references to academic excellence, NAVS values, and future aspirations\n- Ready to copy-paste directly into a yearbook\nGenerate the Graduate Profile Template now:', '2026-05-25 15:07:41', '2026-05-25 15:07:41'),
(4, 3, 'assistant', '**Graduate Profile Template for NAVS Yearbook 2026**\n\nAs a proud graduate of the Northern Antique Vocational School, Class of 2026, I am honored to have been a part of a community that values academic excellence, innovation, and social responsibility. Throughout my journey in NAVS, I have been shaped by the school\'s core values of integrity, resilience, and compassion, which have prepared me to thrive in an ever-changing world. As a student of [Strand Name], I have been equipped with the knowledge, skills, and attitudes necessary to excel in my chosen field and make a positive impact in my community.\n\nMy experience at NAVS has been marked by countless moments of growth, discovery, and achievement. From engaging in rigorous academic pursuits to participating in co-curricular activities, I have been constantly challenged to push beyond my limits and strive for excellence. The unwavering support of my teachers, peers, and family has been instrumental in helping me navigate the ups and downs of my academic journey. As I move forward, I am committed to upholding the NAVS values of excellence, teamwork, and social responsibility, and to using my skills and knowledge to make a meaningful difference in the world.\n\nAs I close this chapter and embark on a new journey, I am filled with excitement and anticipation for the future. I am proud to be part of a community that has instilled in me a strong sense of purpose and direction. I am confident that the skills, values, and relationships I have developed during my time at NAVS will serve as a solid foundation for my future endeavors. I look forward to pursuing my passions, exploring new opportunities, and making a positive impact in my community and beyond. To my fellow graduates, I offer these words of encouragement: as we go forth, let us remain true to ourselves, our values, and our aspirations, and let us strive to make a lasting impact in the world.\n\nAs I reflect on my time at NAVS, I am reminded of the importance of perseverance, hard work, and determination. I am grateful for the experiences, lessons, and memories that have shaped me into the person I am today. To the faculty, staff, and administration of NAVS, I extend my sincerest gratitude for your guidance, support, and dedication to our education and well-being. As I move forward, I will carry the NAVS spirit with me, and I will strive to make my alma mater proud. Congratulations to the Class of 2026! We did it!', '2026-05-25 15:07:44', '2026-05-25 15:07:44'),
(5, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2019\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands\n- Batch year is 2019\n- Length: 2-4 paragraphs\n- formal and professional tone\n- Include references to academic excellence, NAVS values, and future aspirations\n- Ready to copy-paste directly into a yearbook\nGenerate the Foreword / Principal\'s Message now:', '2026-05-25 17:55:48', '2026-05-25 17:55:48'),
(6, 3, 'assistant', '**Foreword / Principal\'s Message**\n\nIt is with great pride and joy that I welcome you to the Northern Antique Vocational School Yearbook for the Class of 2019. As we celebrate the achievements and milestones of our graduating students, we also reflect on the values and principles that have guided them throughout their journey in our institution. At NAVS, we have always been committed to providing a holistic education that combines academic excellence with character development, social responsibility, and vocational skills. Our students have been nurtured in an environment that encourages curiosity, creativity, and critical thinking, and we are proud of the well-rounded individuals they have become.\n\nAs we bid farewell to the Class of 2019, we are confident that they are equipped with the knowledge, skills, and attitudes necessary to succeed in their chosen paths. Our students have excelled in various fields, from science and technology to humanities and vocational arts, and we are proud of their achievements. We are also proud of the values they have internalized, including integrity, resilience, and compassion, which will serve as their guiding principles as they navigate the complexities of the real world. As they move forward, we encourage them to remain true to themselves, their values, and their aspirations, and to strive to make a positive impact in their communities and beyond.\n\nAs I look back on the journey of our graduating students, I am reminded of the importance of perseverance, hard work, and determination. I am grateful to our faculty, staff, and administration for their tireless efforts in providing our students with a supportive and stimulating learning environment. I also extend my sincerest appreciation to our parents and guardians for their unwavering support and partnership in the education of their children. To the Class of 2019, I offer these words of wisdom: as you go forth, remember that your education is not just about what you have learned, but also about who you have become. May you always stay true to your values, pursue your passions, and make a lasting impact in the world.\n\nAs we close this chapter and embark on a new journey, we are filled with excitement and anticipation for the future. We are proud of the Class of 2019 and all that they have achieved, and we are confident that they will make a positive difference in the world. Congratulations to our graduates! May your future be bright, and may you always remain proud to be a part of the NAVS community.', '2026-05-25 17:55:51', '2026-05-25 17:55:51'),
(7, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2019\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands\n- Batch year is 2019\n- Length: 2-4 paragraphs\n- formal and professional tone\n- Include references to academic excellence, NAVS values, and future aspirations\n- Ready to copy-paste directly into a yearbook\nGenerate the Foreword / Principal\'s Message now:', '2026-05-25 18:37:15', '2026-05-25 18:37:15'),
(8, 3, 'assistant', '**Foreword / Principal\'s Message**\n\nAs we celebrate the accomplishments of the Class of 2019, I am filled with pride and gratitude for the opportunity to serve as the principal of Northern Antique Vocational School. This yearbook is a testament to the hard work, dedication, and perseverance of our students, faculty, and staff. At NAVS, we strive to provide a rigorous and well-rounded education that prepares our students for success in their chosen careers and beyond. Our commitment to academic excellence, combined with our strong emphasis on values such as integrity, respect, and responsibility, has enabled our students to grow into capable, compassionate, and confident individuals.\n\nThe Class of 2019 has been an exceptional group of students, demonstrating a remarkable range of talents, interests, and achievements. From the sciences to the arts, and from vocational skills to leadership roles, our students have excelled in various fields and have made significant contributions to our school community. As they move forward, we are confident that they will carry the NAVS values with them, using their knowledge, skills, and experience to make a positive impact in their communities and the world at large. We are proud of their accomplishments and are excited to see the difference they will make in the years to come.\n\nAs we reflect on the journey of our graduating students, we are reminded of the importance of collaboration, creativity, and critical thinking. Our faculty and staff have worked tirelessly to provide a supportive and stimulating learning environment, and our parents and guardians have been invaluable partners in the education of their children. To the Class of 2019, I offer these words of encouragement: as you embark on the next stage of your journey, remember that your education is a foundation for lifelong learning, growth, and exploration. Stay curious, stay open-minded, and stay committed to your values and aspirations. We are proud of you and have no doubt that you will achieve great things.\n\nAs we close this chapter and look to the future, we are filled with hope and optimism. The Class of 2019 will always be remembered as a talented, driven, and compassionate group of individuals who have made a lasting impact on our school community. We wish them all the best as they pursue their dreams and aspirations, and we look forward to seeing the amazing things they will achieve. Congratulations to the Class of 2019! May your future be bright, and may you always remain proud to be a part of the NAVS family.', '2026-05-25 18:37:18', '2026-05-25 18:37:18'),
(9, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2019\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands\n- Batch year is 2019\n- Length: 2-4 paragraphs\n- formal and professional tone\n- Include references to academic excellence, NAVS values, and future aspirations\n- Ready to copy-paste directly into a yearbook\nGenerate the Foreword / Principal\'s Message now:', '2026-05-25 19:26:27', '2026-05-25 19:26:27'),
(10, 3, 'assistant', '**Foreword / Principal\'s Message**\n\nIt is my distinct pleasure to introduce the Northern Antique Vocational School Yearbook for the Class of 2019. As we commemorate the achievements of our graduating students, we celebrate not only their academic excellence but also their growth into capable, compassionate, and responsible individuals. At NAVS, we have always been committed to providing a holistic education that fosters intellectual curiosity, creativity, and critical thinking, while also instilling in our students the values of integrity, respect, and social responsibility. The Class of 2019 has embodied these values, and we are proud of the outstanding individuals they have become.\n\nThroughout their journey at NAVS, our students have been encouraged to explore their passions, develop their talents, and pursue their interests. Our faculty and staff have worked tirelessly to provide a supportive and stimulating learning environment, and our parents and guardians have been invaluable partners in the education of their children. The result is a group of graduates who are well-prepared to succeed in their chosen careers and make a positive impact in their communities. As they move forward, we are confident that they will carry the NAVS values with them, using their knowledge, skills, and experience to make a meaningful difference in the world. We are proud of their accomplishments and look forward to seeing the great things they will achieve.\n\nAs we reflect on the journey of our graduating students, we are reminded of the importance of perseverance, hard work, and determination. We are grateful to our faculty, staff, and administration for their dedication and commitment to providing our students with a world-class education. We also extend our sincerest appreciation to our parents and guardians for their unwavering support and partnership in the education of their children. To the Class of 2019, I offer these words of encouragement: as you embark on the next stage of your journey, remember that your education is a foundation for lifelong learning, growth, and exploration. Stay true to your values, pursue your passions, and strive to make a positive impact in the world.\n\nAs we close this chapter and look to the future, we are filled with hope and optimism. The Class of 2019 will always be remembered as a talented, driven, and compassionate group of individuals who have made a lasting impact on our school community. We wish them all the best as they pursue their dreams and aspirations, and we look forward to seeing the amazing things they will achieve. Congratulations to the Class of 2019! May your future be bright, and may you always remain proud to be a part of the NAVS family.', '2026-05-25 19:26:30', '2026-05-25 19:26:30'),
(11, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2019\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands\n- Batch year is 2019\n- Length: 2-4 paragraphs\n- formal and professional tone\n- Include references to academic excellence, NAVS values, and future aspirations\n- Ready to copy-paste directly into a yearbook\n- Do not use emojis\nGenerate the Foreword / Principal\'s Message now:', '2026-05-31 02:07:48', '2026-05-31 02:07:48'),
(12, 3, 'assistant', '**Foreword / Principal\'s Message**\n\nIt is my pleasure to introduce the Northern Antique Vocational School Yearbook for the Class of 2019. As we celebrate the achievements of our graduating students, we recognize not only their academic excellence but also their growth into capable, compassionate, and responsible individuals. At NAVS, we have always been committed to providing a holistic education that fosters intellectual curiosity, creativity, and critical thinking, while also instilling in our students the values of integrity, respect, and social responsibility.\n\nThe Class of 2019 has demonstrated exceptional academic achievement, with many students excelling in various fields of study. Our students have been actively engaged in a wide range of extracurricular activities, from sports and arts to community service and leadership roles. These experiences have helped shape them into well-rounded individuals, equipped with the skills, knowledge, and values necessary to succeed in their chosen careers and make a positive impact in their communities. As they move forward, we are confident that they will carry the NAVS values with them, using their knowledge, skills, and experience to make a meaningful difference in the world.\n\nAs we reflect on the journey of our graduating students, we are reminded of the importance of perseverance, hard work, and determination. We are grateful to our faculty, staff, and administration for their dedication and commitment to providing our students with a world-class education. We also extend our sincerest appreciation to our parents and guardians for their unwavering support and partnership in the education of their children. To the Class of 2019, I offer these words of encouragement: as you embark on the next stage of your journey, remember that your education is a foundation for lifelong learning, growth, and exploration. Stay true to your values, pursue your passions, and strive to make a positive impact in the world.\n\nAs we close this chapter and look to the future, we are filled with hope and optimism. The Class of 2019 will always be remembered as a talented, driven, and compassionate group of individuals who have made a lasting impact on our school community. We wish them all the best as they pursue their dreams and aspirations, and we look forward to seeing the amazing things they will achieve. Congratulations to the Class of 2019. May your future be bright, and may you always remain proud to be a part of the NAVS family.', '2026-05-31 02:07:56', '2026-05-31 02:07:56'),
(13, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2019\nStrand: All Strands\nTone: warm and personal\nRequirements:\n- Specific to NAVS and relevant to all strands\n- Batch year is 2019\n- Length: 2-4 paragraphs\n- warm and personal tone\n- Include references to academic excellence, NAVS values, and future aspirations\n- Ready to copy-paste directly into a yearbook\n- Do not use emojis\nGenerate the Foreword / Principal\'s Message now:', '2026-05-31 02:16:25', '2026-05-31 02:16:25'),
(14, 3, 'assistant', '**Foreword / Principal\'s Message**\n\nAs I sit down to write this message, I am filled with a sense of pride and nostalgia. The Class of 2019 has been an extraordinary group of students, and it has been an absolute pleasure to watch them grow and evolve over the years. From their early days as wide-eyed freshmen to their current status as confident and capable seniors, they have consistently demonstrated a commitment to academic excellence, a passion for learning, and a dedication to the values that we hold dear at Northern Antique Vocational School.\n\nAs I look back on the journey of our graduating students, I am reminded of the countless moments of joy, laughter, and triumph that we have shared. From academic achievements and extracurricular successes to personal growth and self-discovery, our students have experienced it all. And through it all, they have remained true to the values that we cherish at NAVS: integrity, respect, and a commitment to making a positive impact in the world. As they move forward into the next chapter of their lives, I have no doubt that they will carry these values with them, using their knowledge, skills, and experience to make a meaningful difference in their communities and beyond.\n\nAs I think about the future, I am filled with excitement and anticipation. The Class of 2019 is a talented, driven, and compassionate group of individuals, and I have no doubt that they will achieve great things. They will go on to pursue their passions, to chase their dreams, and to make a lasting impact in the world. And as they do, they will always be remembered as part of the NAVS family, a community that values academic excellence, personal growth, and social responsibility. To the Class of 2019, I offer these words of encouragement: never forget where you came from, always stay true to your values, and never stop pursuing your dreams.\n\nAs we close this chapter and look to the future, I want to express my deepest gratitude to the entire NAVS community. To our students, thank you for being such a joy to work with. To our faculty and staff, thank you for your tireless efforts and unwavering dedication. And to our parents and guardians, thank you for your support and partnership. Together, we have created a truly special place, a place where students can grow, learn, and thrive. Congratulations to the Class of 2019, and may your future be bright.', '2026-05-31 02:16:28', '2026-05-31 02:16:28'),
(15, 3, 'user', 'Generate a Batch Summary for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2024\nStrand: All Strands\nTone: warm and personal\nRequirements:\n- Specific to NAVS and relevant to all strands\n- Batch year is 2024\n- Length: 2-4 paragraphs\n- warm and personal tone\n- Include references to academic excellence, NAVS values, and future aspirations\n- Ready to copy-paste directly into a yearbook\n- Do not use emojis\nGenerate the Batch Summary now:', '2026-06-02 00:35:25', '2026-06-02 00:35:25'),
(16, 3, 'assistant', '**Batch Summary**\n\nThe Class of 2024 is a truly special group of individuals, and it has been an absolute pleasure to watch them grow and evolve over the years. From their early days as wide-eyed freshmen to their current status as confident and capable seniors, they have consistently demonstrated a commitment to academic excellence, a passion for learning, and a dedication to the values that we hold dear at Northern Antique Vocational School. Whether they were excelling in the classroom, participating in extracurricular activities, or simply being there for one another, the Class of 2024 has shown time and time again that they are a talented, driven, and compassionate group of individuals.\n\nAs we look back on the journey of the Class of 2024, we are reminded of the countless moments of joy, laughter, and triumph that we have shared. From academic achievements and extracurricular successes to personal growth and self-discovery, our students have experienced it all. And through it all, they have remained true to the values that we cherish at NAVS: integrity, respect, and a commitment to making a positive impact in the world. The Class of 2024 is a shining example of what it means to be a part of the NAVS community, and we are so proud of the people they have become. As they move forward into the next chapter of their lives, we have no doubt that they will carry these values with them, using their knowledge, skills, and experience to make a meaningful difference in their communities and beyond.\n\nThe Class of 2024 is a diverse and talented group, with students from all strands and backgrounds coming together to form a vibrant and dynamic community. They have been actively engaged in a wide range of extracurricular activities, from sports and arts to community service and leadership roles. They have also been dedicated to their academic pursuits, with many students excelling in their chosen fields of study. As they go their separate ways, we know that they will take the lessons they have learned and the values they have developed at NAVS with them, using them to make a positive impact in the world. We are excited to see the great things they will achieve, and we are honored to have been a part of their journey.\n\nAs we close this chapter and look to the future, we want to express our deepest gratitude to the Class of 2024 for being such a joy to work with. We are so proud of the people they have become, and we are excited to see the difference they will make in the world. To the Class of 2024, we offer these words of encouragement: never forget where you came from, always stay true to your values, and never stop pursuing your dreams. Congratulations, and may your future be bright. We will miss you, but we know that you are ready to take on the world.', '2026-06-02 00:35:31', '2026-06-02 00:35:31'),
(17, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2024\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands graduates\n- Appropriate length for a printed yearbook section\n- Do not use placeholder text\n- Write in complete paragraphs', '2026-06-07 04:49:17', '2026-06-07 04:49:17'),
(18, 3, 'assistant', '**Foreword / Principal\'s Message**\n\nIt is my distinct pleasure to introduce the Northern Antique Vocational School Yearbook for the Class of 2024. As we celebrate the achievements of our graduating students, we recognize not only their academic excellence but also their growth into capable, compassionate, and responsible individuals. At NAVS, we have always been committed to providing a holistic education that fosters intellectual curiosity, creativity, and critical thinking, while also instilling in our students the values of integrity, respect, and social responsibility. The Class of 2024 has embodied these values, and we are proud of the outstanding individuals they have become.\n\nThroughout their journey at NAVS, our students have been actively engaged in a wide range of academic and extracurricular activities, from science and technology to humanities and vocational arts. Our faculty and staff have worked tirelessly to provide a supportive and stimulating learning environment, and our parents and guardians have been invaluable partners in the education of their children. The result is a group of graduates who are well-prepared to succeed in their chosen careers and make a positive impact in their communities. As they move forward, we are confident that they will carry the NAVS values with them, using their knowledge, skills, and experience to make a meaningful difference in the world.\n\nAs we reflect on the journey of our graduating students, we are reminded of the importance of perseverance, hard work, and determination. We are grateful to our faculty, staff, and administration for their dedication and commitment to providing our students with a world-class education. We also extend our sincerest appreciation to our parents and guardians for their unwavering support and partnership in the education of their children. To the Class of 2024, I offer these words of encouragement: as you embark on the next stage of your journey, remember that your education is a foundation for lifelong learning, growth, and exploration. Stay true to your values, pursue your passions, and strive to make a positive impact in the world.\n\nAs we close this chapter and look to the future, we are filled with hope and optimism. The Class of 2024 will always be remembered as a talented, driven, and compassionate group of individuals who have made a lasting impact on our school community. We wish them all the best as they pursue their dreams and aspirations, and we look forward to seeing the amazing things they will achieve. Congratulations to the Class of 2024, and may your future be bright. May you always remain proud to be a part of the NAVS family, and may you always stay true to the values that have guided you throughout your journey.', '2026-06-07 04:49:22', '2026-06-07 04:49:22'),
(19, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2024\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands graduates\n- Appropriate length for a printed yearbook section\n- Do not use placeholder text\n- Write in complete paragraphs', '2026-06-07 04:53:36', '2026-06-07 04:53:36'),
(20, 3, 'assistant', '**Foreword / Principal\'s Message**\n\nAs we celebrate the achievements of the Class of 2024, I am filled with a sense of pride and accomplishment. The graduates of Northern Antique Vocational School have demonstrated exceptional academic excellence, outstanding character, and a deep commitment to the values that our institution holds dear. Throughout their journey at NAVS, our students have been guided by a rigorous and well-rounded curriculum, supported by a dedicated and experienced faculty, and encouraged to explore their passions and interests. The result is a group of individuals who are not only well-prepared for success in their chosen careers but also equipped with the skills, knowledge, and values necessary to make a positive impact in their communities and the world at large.\n\nThe Class of 2024 is a testament to the power of hard work, determination, and perseverance. Our graduates have faced challenges and overcome obstacles, and in doing so, they have developed the resilience, adaptability, and creativity that will serve them well in all their future endeavors. They have also demonstrated a deep commitment to the values of integrity, respect, and social responsibility that are at the heart of the NAVS mission. As they move forward, we are confident that they will carry these values with them, using their knowledge, skills, and experience to make a meaningful difference in the world. We are proud of the people they have become, and we are excited to see the great things they will achieve.\n\nAs we reflect on the journey of our graduating students, we are reminded of the importance of partnership and collaboration. We are grateful to our parents and guardians for their unwavering support and partnership in the education of their children. We also thank our faculty and staff for their dedication and commitment to providing our students with a world-class education. Together, we have created a learning environment that is challenging, supportive, and inclusive, and we are proud of the results. To the Class of 2024, I offer these words of encouragement: as you embark on the next stage of your journey, remember that your education is a foundation for lifelong learning, growth, and exploration. Stay true to your values, pursue your passions, and strive to make a positive impact in the world.\n\nAs we close this chapter and look to the future, we are filled with hope and optimism. The Class of 2024 will always be remembered as a talented, driven, and compassionate group of individuals who have made a lasting impact on our school community. We wish them all the best as they pursue their dreams and aspirations, and we look forward to seeing the amazing things they will achieve. Congratulations to the Class of 2024, and may your future be bright. May you always remain proud to be a part of the NAVS family, and may you always stay true to the values that have guided you throughout your journey.', '2026-06-07 04:53:38', '2026-06-07 04:53:38'),
(21, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2020\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands graduates\n- Appropriate length for a printed yearbook section\n- Do not use placeholder text\n- Write in complete paragraphs', '2026-06-07 05:21:00', '2026-06-07 05:21:00'),
(22, 3, 'assistant', '**Foreword / Principal\'s Message**\n\nAs we celebrate the accomplishments of the Class of 2020, I am filled with a sense of pride and admiration for the outstanding individuals who have graduated from Northern Antique Vocational School. This class has demonstrated exceptional academic excellence, remarkable talent, and a deep commitment to the values that our institution holds dear. Throughout their journey at NAVS, our students have been guided by a rigorous and well-rounded curriculum, supported by a dedicated and experienced faculty, and encouraged to explore their passions and interests. The result is a group of individuals who are not only well-prepared for success in their chosen careers but also equipped with the skills, knowledge, and values necessary to make a positive impact in their communities and the world at large.\n\nThe Class of 2020 is a testament to the power of perseverance, hard work, and determination. Our graduates have faced numerous challenges and overcome obstacles, and in doing so, they have developed the resilience, adaptability, and creativity that will serve them well in all their future endeavors. They have also demonstrated a deep commitment to the values of integrity, respect, and social responsibility that are at the heart of the NAVS mission. As they move forward, we are confident that they will carry these values with them, using their knowledge, skills, and experience to make a meaningful difference in the world. We are proud of the people they have become, and we are excited to see the great things they will achieve.\n\nAs we reflect on the journey of our graduating students, we are reminded of the importance of partnership and collaboration. We are grateful to our parents and guardians for their unwavering support and partnership in the education of their children. We also thank our faculty and staff for their dedication and commitment to providing our students with a world-class education. Together, we have created a learning environment that is challenging, supportive, and inclusive, and we are proud of the results. To the Class of 2020, I offer these words of encouragement: as you embark on the next stage of your journey, remember that your education is a foundation for lifelong learning, growth, and exploration. Stay true to your values, pursue your passions, and strive to make a positive impact in the world.\n\nAs we close this chapter and look to the future, we are filled with hope and optimism. The Class of 2020 will always be remembered as a talented, driven, and compassionate group of individuals who have made a lasting impact on our school community. We wish them all the best as they pursue their dreams and aspirations, and we look forward to seeing the amazing things they will achieve. Congratulations to the Class of 2020, and may your future be bright. May you always remain proud to be a part of the NAVS family, and may you always stay true to the values that have guided you throughout your journey.', '2026-06-07 05:21:02', '2026-06-07 05:21:02'),
(23, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2024\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands graduates\n- Appropriate length for a printed yearbook section\n- Do not use placeholder text\n- Write in complete paragraphs', '2026-06-07 06:27:19', '2026-06-07 06:27:19'),
(24, 3, 'assistant', '**Foreword / Principal\'s Message**\n\nIt is my pleasure to introduce the Northern Antique Vocational School Yearbook for the Class of 2024. As we celebrate the achievements of our graduating students, we recognize not only their academic excellence but also their growth into capable, compassionate, and responsible individuals. At NAVS, we have always been committed to providing a holistic education that fosters intellectual curiosity, creativity, and critical thinking, while also instilling in our students the values of integrity, respect, and social responsibility. The Class of 2024 has embodied these values, and we are proud of the outstanding individuals they have become.\n\nThroughout their journey at NAVS, our students have been actively engaged in a wide range of academic and extracurricular activities, from science and technology to humanities and vocational arts. Our faculty and staff have worked tirelessly to provide a supportive and stimulating learning environment, and our parents and guardians have been invaluable partners in the education of their children. The result is a group of graduates who are well-prepared to succeed in their chosen careers and make a positive impact in their communities. As they move forward, we are confident that they will carry the NAVS values with them, using their knowledge, skills, and experience to make a meaningful difference in the world.\n\nAs we reflect on the journey of our graduating students, we are reminded of the importance of perseverance, hard work, and determination. We are grateful to our faculty, staff, and administration for their dedication and commitment to providing our students with a world-class education. We also extend our sincerest appreciation to our parents and guardians for their unwavering support and partnership in the education of their children. To the Class of 2024, I offer these words of encouragement: as you embark on the next stage of your journey, remember that your education is a foundation for lifelong learning, growth, and exploration. Stay true to your values, pursue your passions, and strive to make a positive impact in the world.\n\nAs we close this chapter and look to the future, we are filled with hope and optimism. The Class of 2024 will always be remembered as a talented, driven, and compassionate group of individuals who have made a lasting impact on our school community. We wish them all the best as they pursue their dreams and aspirations, and we look forward to seeing the amazing things they will achieve. Congratulations to the Class of 2024, and may your future be bright. May you always remain proud to be a part of the NAVS family, and may you always stay true to the values that have guided you throughout your journey.', '2026-06-07 06:27:24', '2026-06-07 06:27:24'),
(25, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2024\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands graduates\n- Appropriate length for a printed yearbook section\n- Do not use placeholder text\n- Write in complete paragraphs', '2026-06-07 06:27:25', '2026-06-07 06:27:25'),
(26, 3, 'assistant', 'You can manage yearbooks from the Yearbook Files page. Generate PDFs or upload existing ones.', '2026-06-07 06:27:26', '2026-06-07 06:27:26'),
(27, 3, 'user', 'Generate a Batch Summary for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2024\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands graduates\n- Appropriate length for a printed yearbook section\n- Do not use placeholder text\n- Write in complete paragraphs', '2026-06-07 06:27:28', '2026-06-07 06:27:28'),
(28, 3, 'assistant', 'You can manage yearbooks from the Yearbook Files page. Generate PDFs or upload existing ones.', '2026-06-07 06:27:29', '2026-06-07 06:27:29'),
(29, 3, 'user', 'Generate a Batch Summary for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2024\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands graduates\n- Appropriate length for a printed yearbook section\n- Do not use placeholder text\n- Write in complete paragraphs', '2026-06-07 06:27:38', '2026-06-07 06:27:38'),
(30, 3, 'assistant', '**Batch Summary**\n\nThe Class of 2024 is a remarkable group of individuals who have demonstrated exceptional academic excellence, outstanding character, and a deep commitment to the values of Northern Antique Vocational School. Throughout their journey at NAVS, our students have been guided by a rigorous and well-rounded curriculum, supported by a dedicated and experienced faculty, and encouraged to explore their passions and interests. As a result, they have developed into capable, compassionate, and responsible individuals who are well-prepared to succeed in their chosen careers and make a positive impact in their communities.\n\nThe Class of 2024 is a diverse and talented group, with students from all strands and backgrounds coming together to form a vibrant and dynamic community. They have been actively engaged in a wide range of extracurricular activities, from science and technology to humanities and vocational arts, and have demonstrated a deep commitment to the values of integrity, respect, and social responsibility. As they move forward, we are confident that they will carry these values with them, using their knowledge, skills, and experience to make a meaningful difference in the world. We are proud of the people they have become, and we are excited to see the great things they will achieve.\n\nAs we reflect on the journey of our graduating students, we are reminded of the importance of perseverance, hard work, and determination. We are grateful to our faculty, staff, and administration for their dedication and commitment to providing our students with a world-class education. We also extend our sincerest appreciation to our parents and guardians for their unwavering support and partnership in the education of their children. The Class of 2024 is a testament to the power of collaboration and community, and we are honored to have been a part of their journey. We wish them all the best as they pursue their dreams and aspirations, and we look forward to seeing the amazing things they will achieve.\n\nAs we close this chapter and look to the future, we are filled with hope and optimism. The Class of 2024 will always be remembered as a talented, driven, and compassionate group of individuals who have made a lasting impact on our school community. We are proud to have been a part of their journey, and we are excited to see the difference they will make in the world. Congratulations to the Class of 2024, and may your future be bright. May you always remain proud to be a part of the NAVS family, and may you always stay true to the values that have guided you throughout your journey.', '2026-06-07 06:27:41', '2026-06-07 06:27:41'),
(31, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2024\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands graduates\n- Appropriate length for a printed yearbook section\n- Do not use placeholder text\n- Write in complete paragraphs', '2026-06-07 07:10:42', '2026-06-07 07:10:42'),
(32, 3, 'assistant', '**Foreword / Principal\'s Message**\n\nAs we celebrate the achievements of the Class of 2024, I am filled with a sense of pride and accomplishment. The graduates of Northern Antique Vocational School have demonstrated exceptional academic excellence, outstanding character, and a deep commitment to the values that our institution holds dear. Throughout their journey at NAVS, our students have been guided by a rigorous and well-rounded curriculum, supported by a dedicated and experienced faculty, and encouraged to explore their passions and interests. The result is a group of individuals who are not only well-prepared for success in their chosen careers but also equipped with the skills, knowledge, and values necessary to make a positive impact in their communities and the world at large.\n\nThe Class of 2024 is a testament to the power of hard work, determination, and perseverance. Our graduates have faced numerous challenges and overcome obstacles, and in doing so, they have developed the resilience, adaptability, and creativity that will serve them well in all their future endeavors. They have also demonstrated a deep commitment to the values of integrity, respect, and social responsibility that are at the heart of the NAVS mission. As they move forward, we are confident that they will carry these values with them, using their knowledge, skills, and experience to make a meaningful difference in the world. We are proud of the people they have become, and we are excited to see the great things they will achieve.\n\nAs we reflect on the journey of our graduating students, we are reminded of the importance of partnership and collaboration. We are grateful to our parents and guardians for their unwavering support and partnership in the education of their children. We also thank our faculty and staff for their dedication and commitment to providing our students with a world-class education. Together, we have created a learning environment that is challenging, supportive, and inclusive, and we are proud of the results. To the Class of 2024, I offer these words of encouragement: as you embark on the next stage of your journey, remember that your education is a foundation for lifelong learning, growth, and exploration. Stay true to your values, pursue your passions, and strive to make a positive impact in the world.\n\nAs we close this chapter and look to the future, we are filled with hope and optimism. The Class of 2024 will always be remembered as a talented, driven, and compassionate group of individuals who have made a lasting impact on our school community. We wish them all the best as they pursue their dreams and aspirations, and we look forward to seeing the amazing things they will achieve. Congratulations to the Class of 2024, and may your future be bright. May you always remain proud to be a part of the NAVS family, and may you always stay true to the values that have guided you throughout your journey.', '2026-06-07 07:10:47', '2026-06-07 07:10:47'),
(33, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2024\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands graduates\n- Appropriate length for a printed yearbook section\n- Do not use placeholder text\n- Write in complete paragraphs', '2026-06-07 07:10:51', '2026-06-07 07:10:51'),
(34, 3, 'assistant', 'You can manage yearbooks from the Yearbook Files page. Generate PDFs or upload existing ones.', '2026-06-07 07:10:52', '2026-06-07 07:10:52'),
(35, 3, 'user', 'Generate a Foreword / Principal\'s Message for the NAVS (Northern Antique Vocational School) Yearbook.\nBatch Year: 2024\nStrand: All Strands\nTone: formal and professional\nRequirements:\n- Specific to NAVS and relevant to all strands graduates\n- Appropriate length for a printed yearbook section\n- Do not use placeholder text\n- Write in complete paragraphs', '2026-06-07 07:10:57', '2026-06-07 07:10:57'),
(36, 3, 'assistant', '**Foreword / Principal\'s Message**\n\nAs we celebrate the achievements of the Class of 2024, I am filled with a sense of pride and accomplishment. The graduates of Northern Antique Vocational School have demonstrated exceptional academic excellence, outstanding character, and a deep commitment to the values that our institution holds dear. Throughout their journey at NAVS, our students have been guided by a rigorous and well-rounded curriculum, supported by a dedicated and experienced faculty, and encouraged to explore their passions and interests. The result is a group of individuals who are not only well-prepared for success in their chosen careers but also equipped with the skills, knowledge, and values necessary to make a positive impact in their communities and the world at large.\n\nAt NAVS, we have always been committed to providing a holistic education that fosters intellectual curiosity, creativity, and critical thinking. Our faculty and staff have worked tirelessly to create a learning environment that is challenging, supportive, and inclusive, and we are proud of the results. The Class of 2024 is a testament to the power of hard work, determination, and perseverance, and we are confident that they will carry the values of integrity, respect, and social responsibility with them as they embark on the next stage of their journey. We are proud of the people they have become, and we are excited to see the great things they will achieve.\n\nAs we reflect on the journey of our graduating students, we are reminded of the importance of partnership and collaboration. We are grateful to our parents and guardians for their unwavering support and partnership in the education of their children. We also thank our faculty and staff for their dedication and commitment to providing our students with a world-class education. Together, we have created a learning environment that is conducive to growth, exploration, and discovery, and we are proud of the results. To the Class of 2024, I offer these words of encouragement: as you embark on the next stage of your journey, remember that your education is a foundation for lifelong learning, growth, and exploration. Stay true to your values, pursue your passions, and strive to make a positive impact in the world.\n\nIn closing, I would like to extend my sincerest congratulations to the Class of 2024 on their graduation from Northern Antique Vocational School. We are proud of their achievements and confident in their ability to make a positive impact in the world. We wish them all the best as they pursue their dreams and aspirations, and we look forward to seeing the amazing things they will achieve. May you always remain proud to be a part of the NAVS family, and may you always stay true to the values that have guided you throughout your journey.', '2026-06-07 07:11:00', '2026-06-07 07:11:00');

-- --------------------------------------------------------

--
-- Table structure for table `alumni`
--

CREATE TABLE `alumni` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `strand` enum('STEM','ABM','HUMSS','GAS','TVL') COLLATE utf8mb4_unicode_ci NOT NULL,
  `year_graduated` smallint UNSIGNED NOT NULL,
  `achievements` text COLLATE utf8mb4_unicode_ci,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `motto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alumni`
--

INSERT INTO `alumni` (`id`, `user_id`, `name`, `email`, `strand`, `year_graduated`, `achievements`, `photo`, `motto`, `created_at`, `updated_at`) VALUES
(1, 2, 'hello hi', 'testing@gmail.com', 'STEM', 2019, NULL, 'alumni_photos/ZrmnWkbuQFZNdKOGXXkfjMavIa8wE0D8P2XS9ugf.jpg', 'hello testing testing testing', '2026-05-07 06:17:42', '2026-05-31 02:08:30'),
(8, 4, 'testing1', 'testing1@gmail.com', 'STEM', 2020, NULL, NULL, NULL, '2026-06-01 23:57:04', '2026-06-01 23:57:04'),
(9, 5, 'testing testing', 'testing2@gmail.com', 'ABM', 2024, NULL, 'alumni_photos/VwJhr5ouicvW8oA1oQg6Pu50k3PiF9sZGJlcTuay.jpg', 'secret hahaha', '2026-06-02 00:00:30', '2026-06-07 07:10:37');

-- --------------------------------------------------------

--
-- Table structure for table `alumni_requests`
--

CREATE TABLE `alumni_requests` (
  `id` bigint UNSIGNED NOT NULL,
  `alumni_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `alumnus_profiles`
--

CREATE TABLE `alumnus_profiles` (
  `id` bigint UNSIGNED NOT NULL,
  `alumni_id` bigint UNSIGNED NOT NULL,
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('Male','Female','Prefer not to say') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `strand` enum('STEM','ABM','HUMSS','GAS','TVL') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year_graduated` smallint UNSIGNED DEFAULT NULL,
  `student_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alt_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `employment_status` enum('Employed','Self-employed','Unemployed','Student','Others') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `position` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alumnus_profiles`
--

INSERT INTO `alumnus_profiles` (`id`, `alumni_id`, `first_name`, `last_name`, `date_of_birth`, `gender`, `strand`, `year_graduated`, `student_id`, `email`, `mobile`, `alt_number`, `address`, `employment_status`, `company`, `position`, `photo`, `created_at`, `updated_at`) VALUES
(1, 1, 'hello', 'hi', '2000-08-27', 'Male', 'STEM', 2019, NULL, 'testing@gmail.com', '09623454221', '09454989048', 'capoyuan, barbaza, antique', 'Employed', 'secret', 'testing', NULL, '2026-05-25 17:20:15', '2026-05-25 17:20:15'),
(2, 9, 'testing', 'testing', NULL, NULL, 'ABM', 2024, NULL, 'testing2@gmail.com', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-06-02 00:00:30', '2026-06-02 00:00:30');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci,
  `status` enum('published','draft') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'published',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `category`, `content`, `status`, `created_at`, `updated_at`) VALUES
(1, 'testing', 'Activity', 'testing', 'published', '2026-06-06 07:25:53', '2026-06-06 07:25:53'),
(2, 'try', 'Workshop', 'try', 'published', '2026-06-06 07:29:42', '2026-06-06 07:29:42'),
(3, 'hi', 'Newsletter', 'hi', 'published', '2026-06-06 07:31:17', '2026-06-06 07:31:17');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `id` bigint UNSIGNED NOT NULL,
  `alumni_id` bigint UNSIGNED NOT NULL,
  `status` enum('open','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `alumni_id`, `status`, `last_message_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'open', '2026-06-07 08:41:42', '2026-05-25 17:20:58', '2026-06-07 08:41:42');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` bigint UNSIGNED NOT NULL,
  `conversation_id` bigint UNSIGNED NOT NULL,
  `sender_id` bigint UNSIGNED NOT NULL,
  `sender_role` enum('admin','alumnus') COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `conversation_id`, `sender_id`, `sender_role`, `body`, `is_read`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'alumnus', '📚 I would like to request the Yearbook for Batch 2019.', 1, '2026-05-25 17:20:59', '2026-05-25 17:48:57'),
(2, 1, 1, 'admin', '✅ Your yearbook request for Batch 2019 has been submitted! The admin will review it shortly. You\'ll be notified once it\'s approved. 📚', 1, '2026-05-25 17:20:59', '2026-05-25 17:20:59'),
(3, 1, 3, 'admin', 'ano', 0, '2026-06-02 01:19:14', '2026-06-02 01:19:14'),
(4, 1, 2, 'alumnus', 'I would like to request the Yearbook for Batch 2019.', 1, '2026-06-02 01:22:16', '2026-06-02 04:49:58'),
(5, 1, 1, 'admin', 'Your yearbook request for Batch 2019 has been submitted. The admin will review it shortly. You will be notified once it is approved.', 1, '2026-06-02 01:22:16', '2026-06-02 01:22:16'),
(6, 1, 3, 'admin', 'hi', 0, '2026-06-07 08:41:41', '2026-06-07 08:41:41'),
(7, 1, 3, 'admin', 'hi', 0, '2026-06-07 08:41:42', '2026-06-07 08:41:42');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_03_06_140207_create_alumni_requests_table', 2),
(5, '2026_03_06_142144_create_announcements_table', 3),
(6, '2026_03_06_143053_create_alumni_table', 4),
(7, '2026_03_06_144456_create_strands_table', 5),
(8, '2026_04_02_004621_create_yearbooks_table', 6),
(9, '2026_04_02_005858_create_settings_table', 6),
(10, '2026_04_03_005526_create_alumnus_profiles_table', 7),
(11, '2026_04_03_031223_add_photo_to_alumni_table', 8),
(12, '2026_04_03_080718_add_role_status_to_users_and_user_id_to_alumni', 8),
(13, '2026_04_03_233000_create_chat_tables', 9),
(14, '2026_05_07_143727_create_yearbook_requests_table', 10),
(15, '2026_05_25_203101_create_admin_ai_messages_table', 11),
(16, '2026_05_25_233022_add_caption_to_alumni_table', 12);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('9HgO4S8x6naZXf1EKBSzI93YiC4MfgFemGLF6UJ2', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiY1p1Q25BVkFpQXZyWHNCalpDNzhldE9JOFFiN202aDJMVUhOMXBlcCI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo0MToiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2FsdW1udXMvY2hhdC91bnJlYWQiO31zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czoyNzoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2xvZ2luIjtzOjU6InJvdXRlIjtzOjU6ImxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1780878038),
('EpB4NFY1DtWEDTfyYj67k20nU8OweBVvqL88yVos', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiMW5JYnB6ajFrREdsRXNhU1AyQ3V5ZzhWMmc4Z3Robm94Y24zallvYyI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fX0=', 1780878037),
('r9B7IKaGFRnPjNTDPyFkkAmaon37Z3rbwufzlzLP', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiSnVmVEtlYjVDWlhweEFPbVc3d1JDUDFEb3dxV3Y2MTZqdG9XUVk4SiI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo0NzoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2FsdW1udXMvY2hhdC9wb2xsP2FmdGVyPTciO31zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czoyNzoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2xvZ2luIjtzOjU6InJvdXRlIjtzOjU6ImxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1780877621);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint UNSIGNED NOT NULL,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `strands`
--

CREATE TABLE `strands` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `graduates` int UNSIGNED NOT NULL DEFAULT '0',
  `icon` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fa-graduation-cap',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `strands`
--

INSERT INTO `strands` (`id`, `code`, `name`, `graduates`, `icon`, `created_at`, `updated_at`) VALUES
(1, 'STEM', 'Science, Technology, Engineering, and Mathematics', 0, 'fa-flask', '2026-05-08 01:10:15', '2026-05-08 01:10:15'),
(2, 'ABM', 'Accountancy, Business, and Management', 0, 'fa-briefcase', '2026-05-08 01:10:15', '2026-05-08 01:10:15'),
(3, 'HUMSS', 'Humanities and Social Sciences', 0, 'fa-book-open', '2026-05-08 01:10:15', '2026-05-08 01:10:15'),
(4, 'GAS', 'General Academic Strand', 0, 'fa-graduation-cap', '2026-05-08 01:10:15', '2026-05-08 01:10:15'),
(5, 'TVL', 'Technical-Vocational-Livelihood', 0, 'fa-screwdriver-wrench', '2026-05-08 01:10:15', '2026-05-08 01:10:15');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'alumnus',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `role`, `status`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Admin User', 'admin@navs.edu.ph', 'admin', 'active', NULL, '$2y$12$0vl9IB.dOCq3ndFcu27fFejlt8N2zAvxBsJUQDx9GQNPHGJc/jtUi', NULL, '2026-03-06 02:24:51', '2026-04-04 16:08:50'),
(2, 'testing', 'testing@gmail.com', 'alumnus', 'active', NULL, '$2y$12$2gOGzal9n6LDZT/cXAj/VexFgIgBgfumPCLyLC9mEgQ9gwVcJ4Vy6', NULL, '2026-05-07 06:17:42', '2026-05-07 06:17:42'),
(3, 'Admin User', 'admin@gmail.com', 'admin', 'active', NULL, '$2y$12$ZVaxHM7Jxg30e2Np4p/PiuluScmPFbmJEVDIDGdV2VLy7g11e9Bm2', NULL, '2026-05-24 22:47:22', '2026-05-24 22:47:22'),
(4, 'testing1', 'testing1@gmail.com', 'alumnus', 'active', NULL, '$2y$12$gdbGHIUiOw59pTK6m0HX7er65YPpTfx41wuiBcFQ9wzvg45YR3fCG', NULL, '2026-06-01 23:57:04', '2026-06-01 23:57:04'),
(5, 'testing testing', 'testing2@gmail.com', 'alumnus', 'active', NULL, '$2y$12$mJwMe31mexhR00dbN2vxGemIlBJ7EvtaJ6eTscqDTaPCAHm5ee1na', NULL, '2026-06-02 00:00:30', '2026-06-02 00:00:30');

-- --------------------------------------------------------

--
-- Table structure for table `yearbooks`
--

CREATE TABLE `yearbooks` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch_year` smallint UNSIGNED NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` bigint UNSIGNED NOT NULL,
  `downloads` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `yearbooks`
--

INSERT INTO `yearbooks` (`id`, `title`, `batch_year`, `file_path`, `file_name`, `file_size`, `downloads`, `created_at`, `updated_at`) VALUES
(3, 'Yearbook 2024 – ABM', 2024, 'yearbooks/yearbook_2024_ABM_1780389953.pdf', 'yearbook_2024_ABM_1780389953.pdf', 1675516, 4, '2026-06-02 00:45:56', '2026-06-02 06:04:57'),
(5, 'Yearbook 2024', 2024, 'yearbooks/yearbook_2024_1780842740.pdf', 'yearbook_2024_1780842740.pdf', 1675297, 0, '2026-06-07 06:32:21', '2026-06-07 06:32:21'),
(6, 'Yearbook 2024', 2024, 'yearbooks/yearbook_2024_1780845083.pdf', 'yearbook_2024_1780845083.pdf', 1675658, 1, '2026-06-07 07:11:24', '2026-06-07 07:11:49'),
(7, 'Yearbook 2019', 2019, 'yearbooks/yearbook_2019_1780849788.pdf', 'yearbook_2019_1780849788.pdf', 1675793, 0, '2026-06-07 08:29:50', '2026-06-07 08:29:50');

-- --------------------------------------------------------

--
-- Table structure for table `yearbook_requests`
--

CREATE TABLE `yearbook_requests` (
  `id` bigint UNSIGNED NOT NULL,
  `alumni_id` bigint UNSIGNED NOT NULL,
  `batch_year` smallint UNSIGNED NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `yearbook_requests`
--

INSERT INTO `yearbook_requests` (`id`, `alumni_id`, `batch_year`, `note`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2019, 'Requested via portal button', 'approved', '2026-05-25 17:20:59', '2026-05-25 18:36:54');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_ai_messages`
--
ALTER TABLE `admin_ai_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_ai_messages_user_id_foreign` (`user_id`);

--
-- Indexes for table `alumni`
--
ALTER TABLE `alumni`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `alumni_email_unique` (`email`),
  ADD KEY `alumni_user_id_foreign` (`user_id`);

--
-- Indexes for table `alumni_requests`
--
ALTER TABLE `alumni_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `alumni_requests_alumni_id_unique` (`alumni_id`);

--
-- Indexes for table `alumnus_profiles`
--
ALTER TABLE `alumnus_profiles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `alumnus_profiles_alumni_id_foreign` (`alumni_id`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `conversations_alumni_id_foreign` (`alumni_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `messages_conversation_id_foreign` (`conversation_id`),
  ADD KEY `messages_sender_id_foreign` (`sender_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `settings_key_unique` (`key`);

--
-- Indexes for table `strands`
--
ALTER TABLE `strands`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `strands_code_unique` (`code`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- Indexes for table `yearbooks`
--
ALTER TABLE `yearbooks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `yearbook_requests`
--
ALTER TABLE `yearbook_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `yearbook_requests_alumni_id_foreign` (`alumni_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_ai_messages`
--
ALTER TABLE `admin_ai_messages`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `alumni`
--
ALTER TABLE `alumni`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `alumni_requests`
--
ALTER TABLE `alumni_requests`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `alumnus_profiles`
--
ALTER TABLE `alumnus_profiles`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `strands`
--
ALTER TABLE `strands`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `yearbooks`
--
ALTER TABLE `yearbooks`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `yearbook_requests`
--
ALTER TABLE `yearbook_requests`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_ai_messages`
--
ALTER TABLE `admin_ai_messages`
  ADD CONSTRAINT `admin_ai_messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `alumni`
--
ALTER TABLE `alumni`
  ADD CONSTRAINT `alumni_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `alumnus_profiles`
--
ALTER TABLE `alumnus_profiles`
  ADD CONSTRAINT `alumnus_profiles_alumni_id_foreign` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_alumni_id_foreign` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `yearbook_requests`
--
ALTER TABLE `yearbook_requests`
  ADD CONSTRAINT `yearbook_requests_alumni_id_foreign` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
