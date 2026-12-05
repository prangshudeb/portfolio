<?php
/**
 * ONE-TIME SEED SCRIPT.
 *
 * Loads the portfolio content you already had in the static index.html
 * into the database, so the admin panel starts with everything in
 * place instead of an empty site. Safe to run only once — it refuses
 * to run again if certifications already exist.
 *
 * Usage: open this file in your browser once
 *   https://yourdomain.com/seed.php
 * or run on the CLI:
 *   php seed.php
 * Then DELETE this file (or at least rename it) — it should not stay
 * reachable on a live site.
 *
 * NOTE: this script references image/PDF paths under assets/... —
 * copy your existing `assets` folder (certs, edu, pdfs, etc. that you
 * already uploaded for the static site) into this project's root so
 * those paths keep working. Anything you add later through the admin
 * panel is stored under uploads/ instead.
 */

require_once __DIR__ . '/includes/db.php';

$pdo = db();

try {
    $already = $pdo->query('SELECT COUNT(*) c FROM certifications')->fetch()['c'];
} catch (PDOException $e) {
    die(
        "Could not read the 'certifications' table.\n\n" .
        "This almost always means schema.sql was not imported successfully into " .
        "the database config.php is pointing at (DB_NAME = '" . DB_NAME . "' on host '" . DB_HOST . "').\n\n" .
        "Fix: open phpMyAdmin (or your host's DB tool), select database '" . DB_NAME . "', " .
        "check the 'Structure' tab — you should see 9 tables (admin_users, settings, hero_stats, " .
        "certifications, cert_items, education, experience, achievement_slides, notices, page_visits, " .
        "downloads, posts). If the list is empty or incomplete, re-import schema.sql there directly, " .
        "then reload this page.\n\n" .
        "Raw error: " . $e->getMessage() . "\n"
    );
}

if ($already > 0) {
    die("Seed skipped — certifications table already has $already row(s). Delete this file; use the admin panel from here on.\n");
}

$pdo->beginTransaction();

try {
    // ----------------------------------------------------------------
    // Admin user — CHANGE THIS PASSWORD before/after seeding.
    // ----------------------------------------------------------------
    $adminUser = 'admin';
    $adminPass = 'ChangeThisPassword123!';
    $pdo->prepare('INSERT IGNORE INTO admin_users (username, password_hash, role) VALUES (?, ?, ?)')
        ->execute([$adminUser, password_hash($adminPass, PASSWORD_DEFAULT), 'superadmin']);

    // ----------------------------------------------------------------
    // Settings
    // ----------------------------------------------------------------
    $settings = [
        'letterhead_left'  => 'e-Governance Dossier · SeMT, Tripura · NeGD / DIC / MeitY',
        'letterhead_right' => 'File No. SEMT/TRP/PD/2026 · Dated 17.08.2026',
        'site_title'       => 'Prangshu Deb — IT Consultant, e-Governance & Digital Transformation',
        'site_description' => 'Portfolio dossier of Prangshu Deb, IT Consultant (SeMT Tripura, NeGD/DIC/MeitY) — e-Governance, digital transformation and techno-program management.',
        'brand_initials'   => 'PD',
        'brand_name'       => 'Prangshu Deb',
        'brand_role'       => 'IT Consultant · e-Governance',
        'hero_eyebrow'     => 'Portfolio Dossier · Ref. PD/e-Gov/01',
        'hero_name'        => 'Prangshu&nbsp;Deb',
        'hero_role'        => 'IT CONSULTANT — e-GOVERNANCE &amp; DIGITAL TRANSFORMATION',
        'hero_lede'        => '11+ years steering government digital-transformation programmes — from bid process management and DPR drafting to statewide capacity building. Currently Consultant, State e-Mission Team (SeMT) Tripura, under NeGD, Digital India Corporation, MeitY, Government of India.',
        'cv_pdf'           => 'assets/pdfs/PrangshuDeb.pdf',
        'service_record_pdf' => 'assets/pdfs/service-record.pdf',
        'contact_email'    => 'prangshu.cse@gmail.com',
        'contact_phone'    => '+91 7005250833',
        'contact_whatsapp' => '+91 9402197362',
        'contact_location' => 'Agartala, Tripura (West) – 799001',
        'linkedin_url'     => '',
        'posts_rss_url'    => '',
        'stamp_years'      => '11+',
        'stamp_ring_text'  => 'e-GOVERNANCE · DIGITAL TRANSFORMATION · IT CONSULTANT ·',
        'sign_name'        => 'Prangshu Deb',
        'sign_sub'         => 'IT Consultant · SeMT, Tripura · NeGD, DIC, MeitY, Govt. of India',
    ];
    $setStmt = $pdo->prepare('INSERT INTO settings (meta_key, meta_value) VALUES (?, ?)');
    foreach ($settings as $k => $v) $setStmt->execute([$k, $v]);

    // ----------------------------------------------------------------
    // Hero stats
    // ----------------------------------------------------------------
    $heroStats = [
        ['11+', 'RFPs managed, single cycle'],
        ['250+', 'Interns coordinated'],
        ['33+', 'Certifications completed'],
        ['10+', 'Depts. advised concurrently'],
    ];
    $hsStmt = $pdo->prepare('INSERT INTO hero_stats (num, label, sort_order) VALUES (?, ?, ?)');
    foreach ($heroStats as $i => $s) $hsStmt->execute([$s[0], $s[1], $i]);

    // ----------------------------------------------------------------
    // Certifications (+ bundle sub-items)
    // ----------------------------------------------------------------
    $certStmt = $pdo->prepare(
        'INSERT INTO certifications (title, issuer, year, courses_label, is_bundle, cert_image, cert_pdf, highlight, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $itemStmt = $pdo->prepare(
        'INSERT INTO cert_items (certification_id, title, issuer, year, cert_image, cert_pdf, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    $certs = [
        [
            'title' => 'Google AI Professional Certificate', 'issuer' => 'Google via Coursera', 'year' => '2026',
            'courses' => '7 courses',
            'certImage' => 'assets/certs/google-ai/google-ai-00-overall.jpg', 'certPdf' => 'assets/pdfs/google-ai-00-overall.pdf',
            'subCerts' => [
                ['Google AI Professional Certificate (Overall)', 'Google via Coursera', 'Mar 17, 2026', 'assets/certs/google-ai/google-ai-00-overall.jpg', 'assets/pdfs/GoogleAI/google-ai-00-overall.pdf'],
                ['AI Fundamentals', 'Google via Coursera', 'Mar 9, 2026', 'assets/certs/google-ai/google-ai-01-fundamentals.jpg', 'assets/pdfs/GoogleAI/google-ai-01-fundamentals.pdf'],
                ['AI for Brainstorming and Planning', 'Google via Coursera', 'Mar 10, 2026', 'assets/certs/google-ai/google-ai-02-brainstorming.jpg', 'assets/pdfs/GoogleAI/google-ai-02-brainstorming.pdf'],
                ['AI for Research and Insights', 'Google via Coursera', 'Mar 13, 2026', 'assets/certs/google-ai/google-ai-03-research.jpg', 'assets/pdfs/GoogleAI/google-ai-03-research.pdf'],
                ['AI for Writing and Communicating', 'Google via Coursera', 'Mar 13, 2026', 'assets/certs/google-ai/google-ai-04-writing.jpg', 'assets/pdfs/GoogleAI/google-ai-04-writing.pdf'],
                ['AI for Content Creation', 'Google via Coursera', 'Mar 15, 2026', 'assets/certs/google-ai/google-ai-05-content.jpg', 'assets/pdfs/GoogleAI/google-ai-05-content.pdf'],
                ['AI for Data Analysis', 'Google via Coursera', 'Mar 16, 2026', 'assets/certs/google-ai/google-ai-06-data.jpg', 'assets/pdfs/GoogleAI/google-ai-06-data.pdf'],
                ['AI for App Building', 'Google via Coursera', 'Mar 17, 2026', 'assets/certs/google-ai/google-ai-07-app.jpg', 'assets/pdfs/GoogleAI/google-ai-07-app.pdf'],
            ],
        ],
        [
            'title' => 'Google Data Analytics Professional Certificate', 'issuer' => 'Google via Coursera', 'year' => '2025',
            'courses' => '9 courses',
            'certImage' => 'assets/certs/google-data-analytics/gda-00-overall.jpg', 'certPdf' => 'assets/pdfs/google-data-analytics/gda-00-overall.pdf',
            'subCerts' => [
                ['Google Data Analytics Professional Certificate (Overall)', 'Google via Coursera', 'Oct 17, 2025', 'assets/certs/google-data-analytics/gda-overall.jpg', 'assets/pdfs/google-data-analytics/gda-overall.pdf'],
                ['Foundations: Data, Data, Everywhere', 'Google via Coursera', 'Sep 12, 2025', 'assets/certs/google-data-analytics/gda01.jpg', 'assets/pdfs/google-data-analytics/gda01.pdf'],
                ['Ask Questions to Make Data-Driven Decisions', 'Google via Coursera', 'Sep 16, 2025', 'assets/certs/google-data-analytics/gda02.jpg', 'assets/pdfs/google-data-analytics/gda02.pdf'],
                ['Prepare Data for Exploration', 'Google via Coursera', 'Sep 19, 2025', 'assets/certs/google-data-analytics/gda03.jpg', 'assets/pdfs/google-data-analytics/gda03.pdf'],
                ['Process Data from Dirty to Clean', 'Google via Coursera', 'Sep 22, 2025', 'assets/certs/google-data-analytics/gda04.jpg', 'assets/pdfs/google-data-analytics/gda04.pdf'],
                ['Analyze Data to Answer Questions', 'Google via Coursera', 'Sep 26, 2025', 'assets/certs/google-data-analytics/gda05.jpg', 'assets/pdfs/google-data-analytics/gda05.pdf'],
                ['Share Data Through the Art of Visualization', 'Google via Coursera', 'Oct 10, 2025', 'assets/certs/google-data-analytics/gda06.jpg', 'assets/pdfs/google-data-analytics/gda06.pdf'],
                ['Data Analysis with R Programming', 'Google via Coursera', 'Oct 15, 2025', 'assets/certs/google-data-analytics/gda07.jpg', 'assets/pdfs/google-data-analytics/gda07.pdf'],
                ['Google Data Analytics Capstone: Complete a Case Study', 'Google via Coursera', 'Oct 17, 2025', 'assets/certs/google-data-analytics/gda08.jpg', 'assets/pdfs/google-data-analytics/gda08.pdf'],
                ['Accelerate Your Job Search with AI', 'Google via Coursera', 'Oct 17, 2025', 'assets/certs/google-data-analytics/gda09.jpg', 'assets/pdfs/google-data-analytics/gda09.pdf'],
            ],
        ],
        [
            'title' => 'IBM Project Manager Professional Certificate', 'issuer' => 'IBM & SkillUp via Coursera', 'year' => '2025',
            'courses' => '8 courses',
            'certImage' => 'assets/certs/ibm-pm/ibm-pm.jpg', 'certPdf' => 'assets/pdfs/ibm-pm/ibm-pm.pdf',
            'subCerts' => [
                ['IBM Project Manager Professional Certificate (Overall)', 'IBM & SkillUp via Coursera', 'Dec 13, 2025', 'assets/certs/ibm-pm/ibm-pm.jpg', 'assets/pdfs/ibm-pm/ibm-pm.pdf'],
                ['Introduction to Project Management', 'IBM via Coursera', 'Nov 7, 2025', 'assets/certs/ibm-pm/pm01.jpg', 'assets/pdfs/ibm-pm/pm01.pdf'],
                ['Project Management Foundations, Initiation, and Planning', 'SkillUp via Coursera', 'Nov 28, 2025', 'assets/certs/ibm-pm/pm02.jpg', 'assets/pdfs/ibm-pm/pm02.pdf'],
                ['Project Lifecycle, Information Sharing, and Risk Management', 'SkillUp via Coursera', 'Dec 3, 2025', 'assets/certs/ibm-pm/pm03.jpg', 'assets/pdfs/ibm-pm/pm03.pdf'],
                ['Project Management Communication, Stakeholders & Leadership', 'SkillUp via Coursera', 'Dec 6, 2025', 'assets/certs/ibm-pm/pm04.jpg', 'assets/pdfs/ibm-pm/pm04.pdf'],
                ['Introduction to Agile Development and Scrum', 'IBM via Coursera', 'Dec 10, 2025', 'assets/certs/ibm-pm/pm05.jpg', 'assets/pdfs/ibm-pm/pm05.pdf'],
                ['Project Management Capstone', 'IBM via Coursera', 'Dec 10, 2025', 'assets/certs/ibm-pm/pm06.jpg', 'assets/pdfs/ibm-pm/pm06.pdf'],
                ['Practice Exam for CAPM Certification', 'SkillUp via Coursera', 'Dec 11, 2025', 'assets/certs/ibm-pm/pm07.jpg', 'assets/pdfs/ibm-pm/pm07.pdf'],
                ['Project Management Job Search, Resume, and Interview Prep', 'IBM via Coursera', 'Dec 13, 2025', 'assets/certs/ibm-pm/pm08.jpg', 'assets/pdfs/ibm-pm/pm08.pdf'],
            ],
        ],
        ['title' => 'Large Language Models: Concepts and Applications', 'issuer' => 'IIT Hyderabad via Karmayogi Bharat', 'year' => '2026',
            'certImage' => 'assets/certs/iGOT/Large Language Models - Concepts and Applications.jpg', 'certPdf' => 'assets/pdfs/iGOT/Large Language Models - Concepts and Applications.pdf'],
        ['title' => 'Government e-Marketplace (GeM)', 'issuer' => 'DoPT, Government of India via Karmayogi Bharat', 'year' => '2026',
            'certImage' => 'assets/certs/iGOT/GeM.jpg', 'certPdf' => 'assets/pdfs/iGOT/GeM.pdf'],
        ['title' => 'Guidelines for Indian Government Websites (GIGW) 3.0', 'issuer' => 'Directorate of IT, Govt. of Tripura with ETDC/STQC/MeitY', 'year' => '2026',
            'certImage' => 'assets/certs/iGOT/ehospital-certificate.jpg', 'certPdf' => 'assets/pdfs/iGOT/ehospital-certificate.pdf'],
        ['title' => 'YUVA AI for All', 'issuer' => 'IndiaAI via Karmayogi Bharat', 'year' => '2026',
            'certImage' => 'assets/certs/iGOT/YUVA AI for All.jpg', 'certPdf' => 'assets/pdfs/iGOT/YUVA AI for All.pdf'],
        ['title' => 'AI for Public Governance', 'issuer' => 'Kyndryl via Karmayogi Bharat', 'year' => '2026',
            'certImage' => 'assets/certs/iGOT/AI for Public Governance.jpg', 'certPdf' => 'assets/pdfs/iGOT/AI for Public Governance.pdf'],
        ['title' => 'AI Application in Governance', 'issuer' => 'DoPT, Government of India via Karmayogi Bharat', 'year' => '2025',
            'certImage' => 'assets/certs/iGOT/AI Applications in Government.jpg', 'certPdf' => 'assets/pdfs/iGOT/AI Applications in Government.pdf'],
        ['title' => 'AI led Digital Transformation in Agriculture', 'issuer' => 'DoPT, Government of India via Karmayogi Bharat', 'year' => '2025',
            'certImage' => 'assets/certs/iGOT/AI led Digital Transformation in Agriculture.jpg', 'certPdf' => 'assets/pdfs/iGOT/AI led Digital Transformation in Agriculture.pdf'],
        ['title' => 'AI led Digital Transformation in Urban Governance', 'issuer' => 'DoPT, Government of India via Karmayogi Bharat', 'year' => '2025',
            'certImage' => 'assets/certs/iGOT/ehospital-certificate.jpg', 'certPdf' => 'assets/pdfs/iGOT/ehospital-certificate.pdf'],
        ['title' => 'ChatGPT & GenAI Tools for Government Officials', 'issuer' => 'DoPT, Government of India via Karmayogi Bharat', 'year' => '2025',
            'certImage' => 'assets/certs/iGOT/ChatGPT & Generative AI tools.jpg', 'certPdf' => 'assets/pdfs/iGOT/ChatGPT & Generative AI tools.pdf'],
        ['title' => 'Drone Based or Aerial Surveillance of Forest Areas', 'issuer' => 'DoPT, Government of India via Karmayogi Bharat', 'year' => '2025',
            'certImage' => 'assets/certs/Drone Based or Aerial Surveillance of Forest Areas.jpg', 'certPdf' => 'assets/pdfs/Drone Based or Aerial Surveillance of Forest Areas.pdf'],
        ['title' => 'eOffice Master Trainer', 'issuer' => 'Directorate of IT, Government of Tripura', 'year' => '2023',
            'certImage' => 'assets/certs/ehospital-certificate.jpg', 'certPdf' => 'assets/pdfs/ehospital-certificate.pdf'],
        ['title' => 'Advanced Course on Productivity & Digital Workplace Management', 'issuer' => 'National Productivity Council, MoCI, Government of India', 'year' => '2023',
            'certImage' => 'assets/certs/ehospital-certificate.jpg', 'certPdf' => 'assets/pdfs/ehospital-certificate.pdf'],
        ['title' => 'Six Sigma — Green Belt', 'issuer' => 'Indian Statistical Institute (ISI), Bangalore', 'year' => '2016',
            'certImage' => 'assets/certs/Others/six_sigma.jpg', 'certPdf' => 'assets/pdfs/Others/six_sigma.pdf'],
        ['title' => 'Certified eHospital Professional', 'issuer' => 'NIC, MeitY, Government of India', 'year' => '2016',
            'certImage' => 'assets/certs/ehospital-certificate.jpg', 'certPdf' => 'assets/pdfs/ehospital-certificate.pdf'],
    ];

    foreach ($certs as $i => $c) {
        $isBundle = !empty($c['subCerts']);
        $certStmt->execute([
            $c['title'], $c['issuer'], $c['year'],
            $c['courses'] ?? null,
            $isBundle ? 1 : 0,
            $c['certImage'] ?? null, $c['certPdf'] ?? null,
            0, $i,
        ]);
        $certId = (int)$pdo->lastInsertId();
        if ($isBundle) {
            foreach ($c['subCerts'] as $j => $s) {
                $itemStmt->execute([$certId, $s[0], $s[1], $s[2], $s[3], $s[4], $j]);
            }
        }
    }

    // ----------------------------------------------------------------
    // Education
    // ----------------------------------------------------------------
    $eduStmt = $pdo->prepare(
        'INSERT INTO education (yr, title, institution, letter_image, letter_pdf, sort_order) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $education = [
        ['2014', 'Bachelor of Technology — Computer Science',
            'Institute of Engineering &amp; Management, Kolkata · West Bengal University of Technology · DGPA 7.07 (70.70%)',
            'assets/edu/BTech.jpg', 'assets/pdfs/btech-certificate.pdf'],
        ['2011', 'Diploma — Computer Science',
            'Tripura Institute of Technology, Narsingarh · Tripura University · 68.30%',
            'assets/edu/Diploma.jpg', 'assets/pdfs/diploma-certificate.pdf'],
        ['2008', 'Madhyamik Examination (Class X)',
            'Umakanta Academy, Agartala · Tripura Board of Secondary Education · 67.5%',
            'assets/edu/Madhyamik.jpg', 'assets/pdfs/madhyamik-marksheet.pdf'],
    ];
    foreach ($education as $i => $r) $eduStmt->execute([$r[0], $r[1], $r[2], $r[3], $r[4], $i]);

    // ----------------------------------------------------------------
    // Experience / Service Record
    // ----------------------------------------------------------------
    $expStmt = $pdo->prepare(
        'INSERT INTO experience (title, org, org_short, period, status, bullets, letter_image, letter_pdf, letter_body, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $experiences = [
        ['Consultant, State e-Mission Team (SeMT)', 'NeGD, Digital India Corporation (DIC), MeitY, Govt. of India · Agartala', 'NeGD · DIC · MeitY, Govt. of India', 'Nov 2024 – Present', 'Active',
            "Led the Digital Skilling Hub, Agartala proposal (Concept Note → DPR → SFC format) with NIELIT, presented at MeitY HQ, New Delhi.\nManaged bidding for 11 RFPs — CCTV surveillance, IT infrastructure, Digital Learning Labs — evaluating 8 major bids in one appraisal cycle.\nCoordinated 100+ interns across 15+ institutions; drafted the IT Internship Scheme 2026 and IT Cadre exam syllabi.\nAdvised 7+ departments — Land Records, Police (CCTNS/ICJS), Legislative Assembly (NeVA), Agriculture (SPMU) and more.",
            'assets/NeGD.jpg', 'assets/pdfs/NeGD.pdf',
            'This is to certify that Prangshu Deb has served as Consultant, State e-Mission Team (SeMT), Tripura since November 2024, leading bid process management, digital-skilling programmes and cross-departmental e-Governance consultancy with distinction.'],
        ['MIS Officer (add. charge: Software Programmer)', 'Tripura JICA Project – SCATFORM, Forest Dept. · Agartala', 'Tripura JICA Project (SCATFORM)', 'Oct 2021 – Nov 2024', 'Closed',
            "Rolled out the MIS system across project units and coordinated software agencies for monitoring.\nManaged RFPs/SNIQs and IT procurement for the Forestry Integrated Geo-Spatial Solutions (FIGS) programme.\nImplemented eOffice within the PMU and ran the MIS-GIS integrated reporting system.",
            'assets/mis-officer-jica.jpg', 'assets/pdfs/mis-officer-jica.pdf',
            'This is to certify that Prangshu Deb was employed as MIS Officer from October 2021 to November 2024, and additionally held charge of Software Programmer, overseeing MIS rollout, IT procurement and system integration for the project.'],
        ['Sub-Divisional Data Analyst', 'Orion Security Solutions Pvt. Ltd. · Tripura JICA Project (SCATFORM) · Agartala', 'Orion Security Solutions Pvt. Ltd.', 'Dec 2019 – Aug 2021', 'Closed',
            "Supported GIS/MIS operations and data integration for the Forest Department.\nCoordinated with stakeholders on MIS/GIS needs and project monitoring.",
            'assets/sub-divisional-data-analyst-orion.jpg', 'assets/pdfs/sub-divisional-data-analyst-orion.pdf',
            'This is to certify that Prangshu Deb served as Sub-Divisional Data Analyst from December 2019 to August 2021, supporting GIS/MIS operations and data integration for the Forest Department.'],
        ['System Administrator', 'Advanced Root Knowledge Informatics Pvt. Ltd. · Agartala', 'Advanced Root Knowledge Informatics Pvt. Ltd.', 'Sep 2017 – Feb 2019', 'Closed',
            "Managed IT project tenders/e-Tenders, database operations and SRS documentation.\nRan training initiatives and handled grievance redressal.",
            'assets/system-administrator-arkipl.jpg', 'assets/pdfs/system-administrator-arkipl.pdf',
            'This is to certify that Prangshu Deb served as System Administrator from September 2017 to February 2019, managing IT project tenders, database operations and technical documentation.'],
        ['Business Analyst', 'Luminous Infoways Pvt. Ltd. · eHospital@NIC, Health Dept. Tripura & Meghalaya', 'Luminous Infoways Pvt. Ltd.', 'Sep 2016 – Aug 2017', 'Closed',
            "Conducted gap analysis and onboarding for AGMC, GBP Hospital and NEIGRIHMS Shillong.\nImplemented ORS, e-Hospital and e-BloodBank modules with NIC state centres.",
            'assets/business-analyst-luminous.jpg', 'assets/pdfs/business-analyst-luminous.pdf',
            'This is to certify that Prangshu Deb served as Business Analyst from September 2016 to August 2017, conducting gap analysis and implementing eHospital modules across partner hospitals.'],
        ['Support Engineer', 'CMS Computer Ltd. · Tripura ePDS Project, Food & Civil Supplies Dept.', 'CMS Computer Ltd.', 'Aug 2015 – Aug 2016', 'Closed',
            "Digitised rationing processes under the Public Distribution System.\nMaintained ERCMS, FEAST and ePDS portals; managed PDS data at SDM Office, Mohanpur.",
            'assets/support-engineer-cms.jpg', 'assets/pdfs/support-engineer-cms.pdf',
            'This is to certify that Prangshu Deb served as Support Engineer from August 2015 to August 2016, digitising rationing processes under the Public Distribution System.'],
        ['Software Developer', 'Computer Integrated Service Solution · Agartala', 'Computer Integrated Service Solution', 'Jun 2014 – Jul 2015', 'Closed',
            "Designed and built the company website with HTML/CSS.\nAssisted in preparing project reports, SRS, RFPs and SNIQs.",
            'assets/software-developer-ciss.jpg', 'assets/pdfs/software-developer-ciss.pdf',
            'This is to certify that Prangshu Deb served as Software Developer from June 2014 to July 2015, designing the company website and assisting in project documentation.'],
    ];
    foreach ($experiences as $i => $r) {
        $expStmt->execute([$r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $r[7], $r[8], $i]);
    }

    // ----------------------------------------------------------------
    // Special Achievement slides
    // ----------------------------------------------------------------
    $slideStmt = $pdo->prepare(
        'INSERT INTO achievement_slides
            (eyebrow, title, sub_heading, body_html, medal_svg, tags, button_text, button_type, button_url, cert_image, cert_pdf, secondary_text, secondary_url, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $medalAiDaksh = '<path d="M45 0 L105 0 L105 90 L75 72 L45 90 Z" fill="#7E1C2A" stroke="#B08D3F" stroke-width="1.5"/><path d="M45 0 L105 0 L105 90 L75 72 L45 90 Z" fill="none" stroke="#12233F" stroke-width="0.5" opacity="0.4"/><circle cx="75" cy="122" r="52" fill="#12233F" stroke="#B08D3F" stroke-width="3"/><circle cx="75" cy="122" r="43" fill="none" stroke="#B08D3F" stroke-width="1" stroke-dasharray="2 3"/><text x="75" y="112" text-anchor="middle" fill="#B08D3F" font-family="Source Serif 4, serif" font-size="15" font-weight="700">AI</text><text x="75" y="130" text-anchor="middle" fill="#F3EFE4" font-family="IBM Plex Mono, monospace" font-size="9" letter-spacing="1.5">DAKSH</text><text x="75" y="144" text-anchor="middle" fill="#8C97AC" font-family="IBM Plex Mono, monospace" font-size="6.5" letter-spacing="1">iGOT KARMAYOGI</text>';

    $medalDigitalSkilling = '<path d="M45 0 L105 0 L105 90 L75 72 L45 90 Z" fill="#7E1C2A" stroke="#B08D3F" stroke-width="1.5"/><path d="M45 0 L105 0 L105 90 L75 72 L45 90 Z" fill="none" stroke="#12233F" stroke-width="0.5" opacity="0.4"/><circle cx="75" cy="122" r="52" fill="#12233F" stroke="#B08D3F" stroke-width="3"/><circle cx="75" cy="122" r="43" fill="none" stroke="#B08D3F" stroke-width="1" stroke-dasharray="2 3"/><path d="M75 98 L95 110 L95 134 L75 146 L55 134 L55 110 Z" fill="none" stroke="#B08D3F" stroke-width="1.4"/><circle cx="75" cy="122" r="6" fill="#B08D3F"/><circle cx="75" cy="105" r="3" fill="#F3EFE4"/><circle cx="91" cy="115" r="3" fill="#F3EFE4"/><circle cx="91" cy="129" r="3" fill="#F3EFE4"/><circle cx="75" cy="139" r="3" fill="#F3EFE4"/><circle cx="59" cy="129" r="3" fill="#F3EFE4"/><circle cx="59" cy="115" r="3" fill="#F3EFE4"/><text x="75" y="165" text-anchor="middle" fill="#F3EFE4" font-family="IBM Plex Mono, monospace" font-size="8" letter-spacing="1.2">DIGITAL SKILLING</text><text x="75" y="176" text-anchor="middle" fill="#8C97AC" font-family="IBM Plex Mono, monospace" font-size="6.5" letter-spacing="1">NIELIT · MeitY</text>';

    $slides = [
        [
            'Special Achievement', 'AI Daksh Badge', 'Awarded during Sādhana Saptah 2026 · iGOT Karmayogi, Mission Karmayogi',
            '<p><b>Sādhana Saptah 2026</b> was a nationwide capacity-building learning week held from 2–8 April 2026. Organised under Mission Karmayogi by the Department of Personnel &amp; Training (DoPT) and the Capacity Building Commission (CBC), the week marked five years of Mission Karmayogi and centred on building future-ready, citizen-centric civil services.</p><p>Within this week, Prangshu Deb completed <b>12 AI-focused courses in a single session</b> — delivered by IIT Madras, IISc Bengaluru, IIT Hyderabad, Kyndryl, XLRI, IndiaAI, NeGD and ORF — and was awarded the <b>AI Daksh Badge</b> by iGOT Karmayogi in recognition.</p>',
            $medalAiDaksh,
            'IIT Madras,IISc Bengaluru,IIT Hyderabad,Kyndryl,XLRI,IndiaAI,NeGD,ORF',
            'View Badge Certificate →', 'modal', null,
            'assets/certs/ai-daksh-badge.jpg', 'assets/pdfs/ai-daksh-badge.pdf',
            'About Sādhana Saptah ↗', 'https://cbc.gov.in/sadhana-saptah',
        ],
        [
            'Special Achievement', 'Digital Skilling Hub, Agartala', 'Flagship MeitY Project · Presented at MeitY HQ, New Delhi',
            '<p>The <b>Digital Skilling Hub, Agartala</b> is a flagship digital-skilling initiative developed in partnership with <b>NIELIT Agartala</b> under the Ministry of Electronics &amp; Information Technology (MeitY), aimed at building digital literacy and future-ready technical capacity across Tripura.</p><p>Prangshu Deb spearheaded the initiative from conception through execution, and the project was subsequently <b>presented at MeitY Headquarters, New Delhi</b>, in recognition of its impact and design.</p>',
            $medalDigitalSkilling,
            'MeitY,NIELIT Agartala,Dept. of IT, Tripura,Digital Skilling',
            'See Achievement Details ↓', 'link', '#achievements',
            null, null,
            'About MeitY ↗', 'https://www.meity.gov.in',
        ],
        [
            'Special Achievement', 'Digital Skilling Hub, Agartala', 'Flagship MeitY Project · Presented at MeitY HQ, New Delhi',
            '<p>The <b>Digital Skilling Hub, Agartala</b> is a flagship digital-skilling initiative developed in partnership with <b>NIELIT Agartala</b> under the Ministry of Electronics &amp; Information Technology (MeitY), aimed at building digital literacy and future-ready technical capacity across Tripura.</p><p>Prangshu Deb spearheaded the initiative from conception through execution, and the project was subsequently <b>presented at MeitY Headquarters, New Delhi</b>, in recognition of its impact and design.</p>',
            $medalDigitalSkilling,
            'MeitY,NIELIT Agartala,Dept. of IT, Tripura,Digital Skilling',
            'See Achievement Details ↓', 'link', '#achievements',
            null, null,
            'About MeitY ↗', 'https://www.meity.gov.in',
        ],
    ];
    foreach ($slides as $i => $s) {
        $slideStmt->execute([$s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6], $s[7], $s[8], $s[9], $s[10], $s[11], $s[12], $i]);
    }

    // ----------------------------------------------------------------
    // Notices (Key Achievements & Highlights)
    // ----------------------------------------------------------------
    $noticeStmt = $pdo->prepare('INSERT INTO notices (body, sort_order) VALUES (?, ?)');
    $notices = [
        'Received the AI Daksh Badge from iGOT Karmayogi (Sadhana Saptah) for completing 12 AI courses in a single session.',
        'Spearheaded the Digital Skilling Hub, Agartala - a flagship MeitY project with NIELIT Agartala, presented at MeitY HQ, New Delhi.',
        'Managed 11 RFP preparations and 8 bid evaluations across sensitive state-infrastructure projects within a single appraisal period.',
        'Coordinated a Structured Internship Program spanning 250+ interns from 15+ institutions across 10+ batches.',
        'Completed 33+ certifications — Google AI, IBM PM, SAP BA, the iGOT AI suite — reflecting sustained professional development.',
    ];
    foreach ($notices as $i => $n) $noticeStmt->execute([$n, $i]);

    $pdo->commit();
    echo "Seed complete.\n";
    echo "Admin login -> username: $adminUser / password: $adminPass\n";
    echo "IMPORTANT: log in and change this password immediately, then delete seed.php.\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    die('Seed failed, rolled back: ' . $e->getMessage() . "\n");
}
