<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/track.php';

track_visit('home');

$certs      = get_certifications_for_site();
$education  = get_education_for_site();
$experience = get_experience_for_site();
$slides     = get_achievement_slides();
$notices    = get_notices();
$heroStats  = get_hero_stats();
$posts      = get_posts(6);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(get_setting('site_title', 'Portfolio')) ?></title>
<meta name="description" content="<?= e(get_setting('site_description')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600;8..60,700&family=Public+Sans:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root{
    --navy:#12233F;
    --navy-2:#1B3358;
    --paper:#F3EFE4;
    --paper-2:#EAE4D3;
    --seal:#A32638;
    --seal-2:#7E1C2A;
    --gold:#B08D3F;
    --ink:#1C1B19;
    --ink-soft:#4A473F;
    --line:#C9C1AE;
    --line-soft:#DAD3C0;
    --white:#FBF9F3;

    --serif: "Source Serif 4", Georgia, serif;
    --sans: "Public Sans", -apple-system, BlinkMacSystemFont, sans-serif;
    --mono: "IBM Plex Mono", ui-monospace, monospace;
  }

  *{ box-sizing:border-box; }
  html{ scroll-behavior:smooth; }
  body{
    margin:0;
    background:var(--paper);
    color:var(--ink);
    font-family:var(--sans);
    line-height:1.55;
    -webkit-font-smoothing:antialiased;
  }
  @media (prefers-reduced-motion: reduce){
    *{ animation-duration:0.01ms !important; animation-iteration-count:1 !important; transition-duration:0.01ms !important; scroll-behavior:auto !important; }
  }

  a{ color:inherit; }
  img{ max-width:100%; display:block; }

  ::selection{ background:var(--gold); color:var(--white); }

  /* paper texture */
  body::before{
    content:"";
    position:fixed; inset:0;
    pointer-events:none;
    z-index:0;
    background-image:
      radial-gradient(circle at 1px 1px, rgba(28,27,25,0.035) 1px, transparent 0);
    background-size: 3px 3px;
    opacity:0.6;
  }

  .wrap{ max-width:1120px; margin:0 auto; padding:0 32px; position:relative; z-index:1; }
  @media (max-width:640px){ .wrap{ padding:0 20px; } }

  .eyebrow{
    font-family:var(--mono);
    font-size:11px;
    letter-spacing:0.16em;
    text-transform:uppercase;
    color:var(--seal);
    font-weight:600;
    display:flex; align-items:center; gap:10px;
  }
  .eyebrow::before{
    content:"§";
    font-family:var(--serif);
    font-style:italic;
  }

  h1,h2,h3{ font-family:var(--serif); font-weight:600; margin:0; color:var(--navy); }

  /* ===== TOP LETTERHEAD BAR ===== */
  .letterhead-bar{
    background:var(--navy);
    color:var(--paper);
    font-family:var(--mono);
    font-size:11px;
    letter-spacing:0.05em;
  }
  .letterhead-bar .wrap{
    display:flex; justify-content:space-between; align-items:center;
    padding-top:8px; padding-bottom:8px;
    color:#C9CFDC;
    flex-wrap:wrap;
    gap:6px;
  }
  .letterhead-bar b{ color:var(--white); font-weight:600; }

  /* ===== NAV ===== */
  header.site-nav{
    position:sticky; top:0; z-index:50;
    background:rgba(243,239,228,0.92);
    backdrop-filter:blur(6px);
    border-bottom:1px solid var(--line);
  }
  .nav-row{
    display:flex; align-items:center; justify-content:space-between;
    padding:14px 0;
  }
  .nav-brand{ display:flex; align-items:center; gap:12px; text-decoration:none; }
  .nav-seal{
    width:34px; height:34px; border-radius:50%;
    border:1.5px solid var(--navy);
    display:flex; align-items:center; justify-content:center;
    font-family:var(--serif); font-weight:700; font-size:13px;
    color:var(--navy);
    flex-shrink:0;
  }
  .nav-brand-text{ font-family:var(--serif); font-weight:600; font-size:15px; color:var(--navy); line-height:1.2; }
  .nav-brand-text span{ display:block; font-family:var(--mono); font-size:9.5px; letter-spacing:0.08em; color:var(--ink-soft); text-transform:uppercase; font-weight:500; }

  .nav-links{ display:flex; gap:28px; list-style:none; margin:0; padding:0; }
  .nav-links a{
    text-decoration:none; font-size:13.5px; font-weight:600; color:var(--ink-soft);
    letter-spacing:0.01em;
    padding-bottom:3px;
    border-bottom:1.5px solid transparent;
    transition:color .15s, border-color .15s;
  }
  .nav-links a:hover{ color:var(--seal); border-color:var(--seal); }

  .nav-toggle{ display:none; background:none; border:1px solid var(--navy); border-radius:4px; width:36px; height:32px; color:var(--navy); font-size:16px; cursor:pointer; }
  @media (max-width:820px){
    .nav-links{ display:none; }
    .nav-toggle{ display:block; }
    .nav-links.open{
      display:flex; flex-direction:column; gap:0;
      position:absolute; top:100%; left:0; right:0;
      background:var(--paper); border-bottom:1px solid var(--line);
      padding:8px 20px 16px;
    }
    .nav-links.open a{ padding:10px 0; border-bottom:1px solid var(--line-soft); width:100%; }
  }

  /* ===== HERO ===== */
  .hero{ padding:64px 0 72px; position:relative; overflow:hidden; }
  .hero-grid{ display:grid; grid-template-columns:1.35fr 0.9fr; gap:56px; align-items:center; }
  @media (max-width:900px){ .hero-grid{ grid-template-columns:1fr; gap:44px; } }

  .hero .eyebrow{ margin-bottom:16px; }
  .hero h1{
    font-size:clamp(38px,5.4vw,60px);
    line-height:1.02;
    letter-spacing:-0.01em;
    margin-bottom:14px;
    opacity:0; transform:translateY(14px);
    animation: rise .7s ease forwards .15s;
  }
  .hero .role{
    font-family:var(--mono);
    font-size:14px;
    color:var(--seal);
    font-weight:600;
    letter-spacing:0.02em;
    margin-bottom:22px;
    opacity:0; transform:translateY(14px);
    animation: rise .7s ease forwards .28s;
  }
  .hero p.lede{
    font-size:16.5px;
    color:var(--ink-soft);
    max-width:56ch;
    margin-bottom:30px;
    opacity:0; transform:translateY(14px);
    animation: rise .7s ease forwards .38s;
  }
  @keyframes rise{ to{ opacity:1; transform:translateY(0); } }

  .hero-actions{ display:flex; gap:14px; flex-wrap:wrap; opacity:0; animation: rise .7s ease forwards .48s; }
  .btn{
    font-family:var(--sans); font-weight:700; font-size:13.5px;
    padding:13px 22px; border-radius:2px;
    text-decoration:none; display:inline-flex; align-items:center; gap:8px;
    letter-spacing:0.01em;
    transition:transform .15s ease, box-shadow .15s ease;
    cursor:pointer; border:1.5px solid transparent;
  }
  .btn:hover{ transform:translateY(-2px); }
  .btn-primary{ background:var(--seal); color:var(--white); box-shadow:3px 3px 0 var(--navy); }
  .btn-primary:hover{ box-shadow:5px 5px 0 var(--navy); }
  .btn-ghost{ border-color:var(--navy); color:var(--navy); }
  .btn-ghost:hover{ background:var(--navy); color:var(--paper); }

  .hero-contact{
    margin-top:34px; display:flex; gap:26px; flex-wrap:wrap;
    font-family:var(--mono); font-size:12px; color:var(--ink-soft);
    opacity:0; animation: rise .7s ease forwards .58s;
  }
  .hero-contact a{ text-decoration:none; color:var(--ink-soft); }
  .hero-contact span{ display:inline-flex; align-items:center; gap:6px; }

  /* seal / stamp graphic */
  .seal-wrap{ display:flex; justify-content:center; }
  .stamp{
    width:280px; height:280px; position:relative;
    opacity:0; transform:scale(1.5) rotate(-14deg);
    animation: stampIn .5s cubic-bezier(.2,.9,.3,1.2) forwards .55s;
  }
  @keyframes stampIn{
    0%{ opacity:0; transform:scale(1.6) rotate(-14deg); }
    60%{ opacity:1; }
    100%{ opacity:1; transform:scale(1) rotate(-7deg); }
  }
  .stamp svg{ width:100%; height:100%; }

  /* ===== SECTION SCAFFOLDING ===== */
  section{ padding:76px 0; border-top:1px solid var(--line); position:relative; }
  section .section-head{ margin-bottom:40px; }
  section .section-head h2{ font-size:clamp(26px,3.4vw,34px); margin-top:10px; letter-spacing:-0.01em; }
  section .section-head p{ color:var(--ink-soft); max-width:60ch; margin-top:12px; font-size:15px; }

  .reveal{ opacity:0; transform:translateY(22px); transition:opacity .6s ease, transform .6s ease; }
  .reveal.in{ opacity:1; transform:translateY(0); }

  /* ===== ABOUT / SUMMARY STRIP ===== */
  .about-strip{ padding:52px 0; }
  .about-cols{ display:grid; grid-template-columns:repeat(4,1fr); gap:0; border:1px solid var(--line); }
  .about-cols > div{ padding:26px 24px; border-right:1px solid var(--line); }
  .about-cols > div:last-child{ border-right:none; }
  @media (max-width:760px){
    .about-cols{ grid-template-columns:1fr 1fr; }
    .about-cols > div{ border-bottom:1px solid var(--line); }
  }
  .about-cols .num{ font-family:var(--serif); font-size:34px; color:var(--seal); font-weight:600; }
  .about-cols .lbl{ font-family:var(--mono); font-size:11px; text-transform:uppercase; letter-spacing:0.06em; color:var(--ink-soft); margin-top:6px; }

  /* ===== SPECIAL ACHIEVEMENT / HONOUR PANEL — SLIDER ===== */
  .honour-section{ padding:20px 0 76px; }
  .honour-slider{ position:relative; overflow:hidden; }
  .honour-track{ display:flex; transition:transform .45s cubic-bezier(.65,.05,.36,1); }
  .honour-panel{
    position:relative;
    min-width:100%; flex-shrink:0;
    background:linear-gradient(155deg, var(--navy) 0%, #0D1B30 100%);
    border:1px solid var(--gold);
    padding:48px;
    display:grid; grid-template-columns:200px 1fr; gap:44px; align-items:center;
    overflow:hidden;
    box-sizing:border-box;
  }
  @media (max-width:820px){ .honour-panel{ grid-template-columns:1fr; padding:34px 24px 56px; gap:24px; } }
  @media (max-width:480px){ .honour-panel{ padding:26px 18px 52px; gap:20px; } }
  .honour-panel::before{
    content:"";
    position:absolute; inset:0;
    background-image: repeating-linear-gradient(45deg, rgba(176,141,63,0.05) 0 2px, transparent 2px 14px);
    pointer-events:none;
  }
  .honour-nav{
    position:absolute; top:50%; transform:translateY(-50%); z-index:3;
    width:42px; height:42px; border-radius:50%;
    background:rgba(18,35,63,0.85); border:1px solid var(--gold); color:var(--gold);
    font-size:18px; line-height:1; cursor:pointer;
    display:flex; align-items:center; justify-content:center;
    transition:background .15s ease, color .15s ease;
  }
  .honour-nav:hover{ background:var(--gold); color:var(--navy); }
  .honour-nav.prev{ left:14px; }
  .honour-nav.next{ right:14px; }
  @media (max-width:820px){
    .honour-nav{ width:34px; height:34px; font-size:15px; top:92px; transform:none; }
    .honour-nav.prev{ left:8px; }
    .honour-nav.next{ right:8px; }
  }
  @media (max-width:480px){
    .honour-nav{ width:30px; height:30px; font-size:13px; top:70px; }
  }
  .honour-dots{
    position:absolute; bottom:18px; left:50%; transform:translateX(-50%); z-index:3;
    display:flex; gap:9px;
  }
  .honour-dots .dot{
    width:8px; height:8px; border-radius:50%; padding:0;
    background:#3E5580; border:1px solid transparent; cursor:pointer; transition:background .15s ease, transform .15s ease;
  }
  .honour-dots .dot.active{ background:var(--gold); transform:scale(1.15); }
  .medal{ display:flex; justify-content:center; position:relative; z-index:1; }
  .medal svg{ width:150px; height:190px; }
  @media (max-width:820px){ .medal svg{ width:120px; height:152px; } }
  @media (max-width:480px){ .medal svg{ width:96px; height:122px; } }

  .honour-content{ position:relative; z-index:1; }
  .honour-eyebrow{
    font-family:var(--mono); font-size:11px; letter-spacing:0.18em; text-transform:uppercase;
    color:var(--gold); font-weight:700; margin-bottom:14px; display:flex; align-items:center; gap:10px;
  }
  .honour-eyebrow::before{ content:"★"; font-size:11px; }
  .honour-content h2{ color:var(--white); font-size:clamp(24px,3vw,32px); margin-bottom:6px; letter-spacing:-0.01em; }
  .honour-content .honour-sub{ font-family:var(--mono); font-size:12.5px; color:#C9A96A; margin-bottom:20px; letter-spacing:0.02em; }
  .honour-content p{ color:#C7CEDC; font-size:14.5px; line-height:1.7; margin:0 0 14px; max-width:66ch; }
  .honour-content p b{ color:var(--paper); font-weight:600; }
  .honour-courses{
    display:flex; flex-wrap:wrap; gap:8px; margin:20px 0 26px;
  }
  .honour-courses span{
    font-family:var(--mono); font-size:11px; color:#C9A96A; border:1px solid #3E5580; padding:5px 11px;
  }
  .honour-actions{ display:flex; gap:14px; flex-wrap:wrap; align-items:center; }
  .honour-actions .btn-primary{ background:var(--gold); color:var(--navy); box-shadow:3px 3px 0 #7A6229; }
  .honour-actions .btn-primary:hover{ box-shadow:5px 5px 0 #7A6229; }
  .honour-actions a.text-link{ font-family:var(--mono); font-size:12px; color:#9BAAC7; text-decoration:none; border-bottom:1px solid #3E5580; padding-bottom:2px; }
  .honour-actions a.text-link:hover{ color:var(--gold); border-color:var(--gold); }


  /* ===== FILE MOVEMENT REGISTER (experience) ===== */
  .register{ border:1px solid var(--navy); background:var(--white); }
  .register-head-row{
    display:grid; grid-template-columns:64px 160px 1fr 100px;
    background:var(--navy); color:var(--paper);
    font-family:var(--mono); font-size:10.5px; text-transform:uppercase; letter-spacing:0.06em;
    padding:12px 20px;
  }
  @media (max-width:760px){ .register-head-row{ display:none; } }

  .file-row{
    display:grid; grid-template-columns:64px 160px 1fr 100px;
    border-top:1px solid var(--line-soft);
    padding:22px 20px;
    gap:12px;
    align-items:start;
  }
  .file-row:first-of-type{ border-top:none; }
  @media (max-width:760px){
    .file-row{ grid-template-columns:1fr; gap:8px; padding:20px 18px; }
  }
  .file-row .sl{ font-family:var(--mono); color:var(--gold); font-weight:600; font-size:13px; }
  .file-row .period{ font-family:var(--mono); font-size:12px; color:var(--ink-soft); line-height:1.5; }
  .file-row .role h3{ font-size:18px; margin-bottom:3px; }
  .file-row .role .org{ font-size:13px; color:var(--seal); font-weight:600; margin-bottom:10px; }
  .file-row .role ul{ margin:0; padding-left:18px; color:var(--ink-soft); font-size:14px; }
  .file-row .role ul li{ margin-bottom:6px; }
  .file-row .status{ text-align:right; }
  @media (max-width:760px){ .file-row .status{ text-align:left; } }
  .status-badge{
    display:inline-block; font-family:var(--mono); font-size:10px; font-weight:700;
    letter-spacing:0.05em; padding:4px 9px; border:1.5px solid var(--seal); color:var(--seal);
    transform:rotate(-4deg);
    text-transform:uppercase;
  }
  .status-badge.closed{ border-color:var(--ink-soft); color:var(--ink-soft); }

  .file-row{ cursor:pointer; }
  .file-row:hover{ background:#FAF7EE; }
  .file-row:focus-visible{ outline:2px solid var(--seal); outline-offset:-2px; background:#FAF7EE; }
  .file-row .role .view-hint{ margin-top:12px; }

  /* ===== COMPETENCIES (stamped tags) ===== */
  .tag-groups{ display:grid; grid-template-columns:repeat(2,1fr); gap:32px; }
  @media (max-width:760px){ .tag-groups{ grid-template-columns:1fr; } }
  .tag-group h4{
    font-family:var(--mono); font-size:11px; text-transform:uppercase; letter-spacing:0.08em;
    color:var(--seal); margin:0 0 14px; font-weight:700;
  }
  .tag-list{ display:flex; flex-wrap:wrap; gap:9px; }
  .tag{
    font-family:var(--sans); font-size:12.5px; font-weight:600; color:var(--navy);
    border:1.3px solid var(--navy); padding:7px 12px; border-radius:2px;
    background:var(--white);
  }

  /* ===== CERTIFICATIONS ===== */
  .cert-grid{ display:grid; grid-template-columns:repeat(3,1fr); gap:18px; }
  @media (max-width:900px){ .cert-grid{ grid-template-columns:repeat(2,1fr); } }
  @media (max-width:600px){ .cert-grid{ grid-template-columns:1fr; } }
  .cert-card{
    background:var(--white); border:1px solid var(--line); padding:20px 20px 18px;
    position:relative; overflow:hidden; appearance:none; -webkit-appearance:none;
  }
  .cert-card::before{
    content:""; position:absolute; top:0; right:0; width:0; height:0;
    border-style:solid; border-width:0 26px 26px 0; border-color:transparent var(--gold) transparent transparent;
  }
  .cert-card .yr{ font-family:var(--mono); font-size:11px; color:var(--seal); font-weight:700; }
  .cert-card h4{ font-family:var(--serif); font-size:16px; color:var(--navy); margin:8px 0 4px; line-height:1.25; }
  .cert-card .iss{ font-size:12.5px; color:var(--ink-soft); }
  .cert-card.highlight{ border-color:var(--seal); }
  .cert-more{
    display:flex; align-items:center; justify-content:center; text-align:center;
    border:1.5px dashed var(--line); font-family:var(--mono); font-size:13px; color:var(--ink-soft); padding:20px;
  }
  .cert-card{ cursor:pointer; text-align:left; width:100%; font:inherit; color:inherit; transition:transform .15s ease, box-shadow .15s ease, border-color .15s ease; }
  .cert-card:hover{ transform:translateY(-3px); box-shadow:4px 4px 0 var(--navy); border-color:var(--navy); }
  .cert-card:focus-visible{ outline:2px solid var(--seal); outline-offset:2px; }
  .cert-card .view-hint{
    margin-top:12px; font-family:var(--mono); font-size:10.5px; letter-spacing:0.06em; text-transform:uppercase;
    color:var(--gold); display:flex; align-items:center; gap:5px; font-weight:700;
  }
  .view-hint::after{ content:"⤢"; font-size:12px; }
  .cert-tally{
    font-family:var(--mono); font-size:12px; color:var(--ink-soft); margin-bottom:22px;
    border-left:2px solid var(--gold); padding-left:12px;
  }
  .cert-pagination{
    display:flex; align-items:center; justify-content:center; gap:8px; margin-top:32px; flex-wrap:wrap;
  }
  .cert-page-btn{
    font-family:var(--mono); font-size:12.5px; font-weight:700; color:var(--ink-soft);
    background:var(--white); border:1px solid var(--line); padding:8px 13px; cursor:pointer;
    transition:border-color .15s ease, color .15s ease, background .15s ease;
  }
  .cert-page-btn:hover:not(:disabled){ border-color:var(--gold); color:var(--navy); }
  .cert-page-btn.active{ background:var(--navy); border-color:var(--navy); color:var(--white); }
  .cert-page-btn:disabled{ opacity:0.35; cursor:not-allowed; }
  .cert-page-btn.nav{ padding:8px 16px; }
  @media (max-width:600px){ .cert-page-btn{ padding:7px 10px; font-size:11.5px; } }

  /* ===== CERTIFICATE MODAL / VIEWER ===== */
  .cert-modal{
    position:fixed; inset:0; z-index:200;
    background:rgba(18,35,63,0.94);
    display:none; align-items:center; justify-content:center;
    padding:28px;
  }
  .cert-modal.open{ display:flex; }
  .cert-modal-inner{
    max-width:720px; width:100%; max-height:92vh;
    display:flex; flex-direction:column; align-items:center;
    animation: modalIn .25s ease forwards;
  }
  @keyframes modalIn{ from{ opacity:0; transform:scale(0.97) translateY(8px); } to{ opacity:1; transform:scale(1) translateY(0); } }
  .cert-modal-frame{
    background:var(--white); border:1px solid var(--line); padding:10px; box-shadow:0 24px 60px rgba(0,0,0,0.45);
    max-height:70vh; overflow:hidden; display:flex; align-items:center; justify-content:center; width:100%;
  }
  .cert-modal-frame img{ max-width:100%; max-height:66vh; display:block; }
  .cert-modal-caption{ text-align:center; margin-top:18px; color:var(--paper); }
  .cert-modal-caption h4{ font-family:var(--serif); color:var(--white); font-size:19px; margin-bottom:4px; }
  .cert-modal-caption .iss{ font-family:var(--mono); font-size:11.5px; color:#B9C1D1; }
  .cert-modal-caption .note{ font-family:var(--mono); font-size:10px; color:var(--gold); margin-top:10px; letter-spacing:0.04em; }
  .cert-modal-close{
    position:absolute; top:22px; right:28px; background:none; border:1.5px solid #4A6390; color:var(--paper);
    width:38px; height:38px; border-radius:50%; font-size:18px; cursor:pointer; line-height:1;
    display:flex; align-items:center; justify-content:center; transition:border-color .15s, color .15s;
  }
  .cert-modal-close:hover{ border-color:var(--gold); color:var(--gold); }
  .cert-modal-nav{
    position:absolute; top:50%; transform:translateY(-50%);
    background:none; border:1.5px solid #4A6390; color:var(--paper);
    width:44px; height:44px; border-radius:50%; font-size:18px; cursor:pointer;
    display:flex; align-items:center; justify-content:center; transition:border-color .15s, color .15s;
  }
  .cert-modal-nav:hover{ border-color:var(--gold); color:var(--gold); }
  .cert-modal-nav.prev{ left:20px; }
  .cert-modal-nav.next{ right:20px; }
  @media (max-width:640px){
    .cert-modal-nav{ width:36px; height:36px; }
    .cert-modal-nav.prev{ left:6px; } .cert-modal-nav.next{ right:6px; }
    .cert-modal-close{ top:12px; right:12px; }
  }
  .cert-modal-count{ font-family:var(--mono); font-size:10.5px; color:#8C97AC; margin-top:6px; }
  .cert-modal-download{
    display:inline-flex; align-items:center; gap:7px; margin-top:14px;
    font-family:var(--mono); font-size:11.5px; font-weight:700; letter-spacing:0.03em;
    color:var(--navy); background:var(--gold); text-decoration:none;
    padding:9px 16px; border-radius:2px; transition:transform .15s ease, background .15s ease;
  }
  .cert-modal-download:hover{ transform:translateY(-1px); background:#C6A257; }
  .cert-modal-download.hidden{ display:none; }
  .cert-modal-back{
    display:inline-flex; align-items:center; gap:6px; margin-top:12px; margin-right:10px;
    font-family:var(--mono); font-size:11px; font-weight:700; letter-spacing:0.03em;
    color:var(--paper); background:none; border:1px solid #4A6390; cursor:pointer;
    padding:8px 14px; border-radius:2px; transition:border-color .15s, color .15s;
  }
  .cert-modal-back:hover{ border-color:var(--gold); color:var(--gold); }
  .cert-modal-back.hidden{ display:none; }
  .cert-modal-actions{ display:flex; justify-content:center; flex-wrap:wrap; }

  .cert-card .multi-badge{
    display:inline-flex; align-items:center; gap:5px; margin-top:10px;
    font-family:var(--mono); font-size:10px; letter-spacing:0.05em; text-transform:uppercase;
    color:var(--seal); font-weight:700; border:1px solid var(--seal); border-radius:2px; padding:3px 8px;
  }

  /* ===== COURSE LIST MODAL (for bundled multi-course certificates) ===== */
  .cert-list-modal{
    position:fixed; inset:0; z-index:210;
    background:rgba(18,35,63,0.94);
    display:none; align-items:center; justify-content:center;
    padding:28px;
  }
  .cert-list-modal.open{ display:flex; }
  .cert-list-inner{
    max-width:600px; width:100%; max-height:88vh;
    background:var(--white); border:1px solid var(--line); box-shadow:0 24px 60px rgba(0,0,0,0.45);
    display:flex; flex-direction:column;
    animation: modalIn .25s ease forwards;
  }
  .cert-list-head{ padding:26px 28px 18px; border-bottom:1px solid var(--line-soft); position:relative; }
  .cert-list-head h4{ font-family:var(--serif); font-size:20px; color:var(--navy); margin-bottom:4px; padding-right:34px; }
  .cert-list-head .iss{ font-family:var(--mono); font-size:11.5px; color:var(--ink-soft); }
  .cert-list-close{
    position:absolute; top:20px; right:20px; background:none; border:1.5px solid var(--line); color:var(--ink-soft);
    width:32px; height:32px; border-radius:50%; font-size:15px; cursor:pointer; line-height:1;
    display:flex; align-items:center; justify-content:center; transition:border-color .15s, color .15s;
  }
  .cert-list-close:hover{ border-color:var(--seal); color:var(--seal); }
  .cert-list-body{ overflow-y:auto; padding:8px 0; }
  .cert-list-row{
    display:flex; align-items:center; gap:14px; width:100%; text-align:left;
    background:none; border:none; border-bottom:1px solid var(--line-soft);
    padding:14px 28px; cursor:pointer; font:inherit; color:inherit;
    transition:background .15s ease;
  }
  .cert-list-row:last-child{ border-bottom:none; }
  .cert-list-row:hover{ background:rgba(176,141,63,0.08); }
  .cert-list-row:focus-visible{ outline:2px solid var(--seal); outline-offset:-2px; }
  .cert-list-row .n{ font-family:var(--mono); font-size:11px; color:var(--seal); font-weight:700; flex-shrink:0; }
  .cert-list-row .t{ flex:1; font-size:14px; color:var(--navy); font-weight:600; }
  .cert-list-row .hint{ font-family:var(--mono); font-size:10px; color:var(--gold); letter-spacing:0.05em; text-transform:uppercase; flex-shrink:0; }

  /* ===== ACHIEVEMENTS (gazette notice) ===== */
  .gazette{ background:var(--white); border:1px solid var(--line); padding:40px 44px; }
  @media (max-width:640px){ .gazette{ padding:28px 22px; } }
  .gazette-title{ text-align:center; font-family:var(--mono); font-size:11px; letter-spacing:0.16em; color:var(--ink-soft); text-transform:uppercase; margin-bottom:6px; }
  .gazette-sub{ text-align:center; font-family:var(--serif); font-size:22px; color:var(--navy); margin-bottom:26px; }
  .gazette hr{ border:none; border-top:1px solid var(--line); margin:0 0 26px; }
  .notice-list{ counter-reset:notice; list-style:none; margin:0; padding:0; }
  .notice-list li{
    counter-increment:notice;
    display:flex; gap:16px; margin-bottom:20px; font-size:15px; color:var(--ink);
  }
  .notice-list li::before{
    content:counter(notice, decimal-leading-zero);
    font-family:var(--mono); font-weight:700; color:var(--gold); font-size:13px; flex-shrink:0; padding-top:2px;
  }

  /* ===== EDUCATION timeline ===== */
  .edu-line{ position:relative; padding-left:28px; border-left:2px solid var(--line); }
  .edu-item{ position:relative; padding-bottom:32px; }
  .edu-item:last-child{ padding-bottom:0; }
  .edu-item::before{
    content:""; position:absolute; left:-34px; top:4px; width:10px; height:10px; border-radius:50%;
    background:var(--seal); border:2px solid var(--paper); box-shadow:0 0 0 2px var(--seal);
  }
  .edu-item .yr{ font-family:var(--mono); font-size:11.5px; color:var(--seal); font-weight:700; }
  .edu-item h4{ font-family:var(--serif); font-size:18px; color:var(--navy); margin:4px 0 3px; }
  .edu-item .inst{ font-size:13.5px; color:var(--ink-soft); }
  .edu-item.clickable{ cursor:pointer; border-radius:6px; padding:4px 10px 32px 4px; margin-left:-4px; transition:background .15s ease; }
  .edu-item.clickable:hover{ background:rgba(176,141,63,0.08); }
  .edu-item.clickable:focus-visible{ outline:2px solid var(--seal); outline-offset:2px; }
  .edu-item .view-hint{ margin-top:8px; }

  /* ===== CONTACT / CLOSING ===== */
  .closing{ background:var(--navy); color:var(--paper); }
  .closing .wrap{ padding-top:76px; padding-bottom:56px; }
  .closing .eyebrow{ color:var(--gold); }
  .closing .eyebrow::before{ color:var(--gold); }
  .closing h2{ color:var(--white); font-size:clamp(26px,3.6vw,36px); margin-top:10px; }
  .closing p.lede{ color:#B9C1D1; max-width:55ch; margin-top:14px; font-size:15.5px; }

  .sign-block{ margin-top:44px; display:flex; justify-content:space-between; align-items:flex-end; gap:32px; flex-wrap:wrap; }
  .sign-name{ font-family:var(--serif); font-style:italic; font-size:28px; color:var(--white); border-bottom:1.5px solid var(--gold); padding-bottom:8px; display:inline-block; }
  .sign-sub{ font-family:var(--mono); font-size:11px; color:#8C97AC; margin-top:8px; letter-spacing:0.04em; }

  .contact-cards{ display:flex; gap:14px; flex-wrap:wrap; }
  .contact-card{
    border:1px solid #33507A; padding:14px 18px; text-decoration:none;
    font-family:var(--mono); font-size:12.5px; color:var(--paper);
    display:flex; flex-direction:column; gap:4px; min-width:170px;
    transition:border-color .15s, background .15s;
  }
  .contact-card:hover{ border-color:var(--gold); background:#182E4E; }
  .contact-card .k{ color:#8C97AC; text-transform:uppercase; font-size:10px; letter-spacing:0.08em; }

  footer.foot{ background:var(--navy); border-top:1px solid #26426B; }
  footer.foot .wrap{ padding:20px 32px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; }
  footer.foot p{ font-family:var(--mono); font-size:11px; color:#7C879D; margin:0; }
  footer.foot a{ text-decoration:none; color:#B9C1D1; font-family:var(--mono); font-size:11px; }

  .back-top{ font-family:var(--mono); font-size:11px; color:#B9C1D1; text-decoration:none; }
  .back-top:hover{ color:var(--gold); }

  /* ===== LATEST POSTS / UPDATES ===== */
  .post-grid{ display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:20px; margin-top:28px; }
  .post-card{
    display:block; background:var(--white); border:1px solid var(--line); border-radius:4px;
    padding:22px; text-decoration:none; color:inherit; transition:border-color .15s ease, transform .15s ease;
  }
  a.post-card:hover{ border-color:var(--gold); transform:translateY(-2px); }
  .post-card .post-date{ font-family:var(--mono); font-size:10.5px; color:var(--seal); font-weight:700; letter-spacing:0.05em; margin-bottom:8px; }
  .post-card h4{ font-family:var(--serif); font-size:16.5px; color:var(--navy); margin:0 0 8px; line-height:1.35; }
  .post-card p{ font-size:13.5px; color:var(--ink-soft); line-height:1.55; margin:0 0 10px; }
  .post-card .post-link{ font-family:var(--mono); font-size:11px; color:var(--gold); font-weight:700; letter-spacing:0.03em; }
  .post-card-embed{ padding:0; overflow:hidden; }
  .post-card-embed iframe{ width:100%; border:none; display:block; }
</style>
</head>
<body>

<div class="letterhead-bar">
  <div class="wrap">
    <span><?= get_setting('letterhead_left') ?></span>
    <span><?= get_setting('letterhead_right') ?></span>
  </div>
</div>

<header class="site-nav">
  <div class="wrap nav-row">
    <a href="#home" class="nav-brand">
      <span class="nav-seal"><?= e(get_setting('brand_initials', 'PD')) ?></span>
      <span class="nav-brand-text"><?= e(get_setting('brand_name')) ?><span><?= e(get_setting('brand_role')) ?></span></span>
    </a>
    <ul class="nav-links" id="navLinks">
      <li><a href="#home">Home</a></li>
      <li><a href="#honour">Special Achievement</a></li>
      <li><a href="#experience">Service Record</a></li>
      <li><a href="#skills">Skills</a></li>
      <li><a href="#certifications">Certifications</a></li>
      <li><a href="#achievements">Achievements</a></li>
      <li><a href="#education">Education</a></li>
      <?php if (!empty($posts)): ?><li><a href="#posts">Updates</a></li><?php endif; ?>
      <li><a href="#contact">Contact</a></li>
    </ul>
    <button class="nav-toggle" id="navToggle" aria-label="Toggle menu">☰</button>
  </div>
</header>

<main>
  <!-- HERO -->
  <section class="hero" id="home" style="border-top:none;">
    <div class="wrap hero-grid">
      <div>
        <div class="eyebrow"><?= e(get_setting('hero_eyebrow')) ?></div>
        <h1><?= get_setting('hero_name') ?></h1>
        <div class="role"><?= get_setting('hero_role') ?></div>
        <p class="lede"><?= e(get_setting('hero_lede')) ?></p>
        <div class="hero-actions">
          <a href="download.php?type=cv&amp;path=<?= urlencode(get_setting('cv_pdf')) ?>&amp;label=<?= urlencode(get_setting('brand_name', 'CV')) ?>" target="_blank" rel="noopener" class="btn btn-primary">Download my CV →</a>
          <a href="#contact" class="btn btn-ghost">Get in touch</a>
        </div>
        <div class="hero-contact">
          <span>⌖ <?= e(get_setting('contact_location')) ?></span>
          <a href="mailto:<?= e(get_setting('contact_email')) ?>">✉ <?= e(get_setting('contact_email')) ?></a>
          <a href="tel:<?= e(get_setting('contact_phone')) ?>">☏ <?= e(get_setting('contact_phone')) ?></a>
          <?php if (get_setting('linkedin_url')): ?>
          <a href="<?= e(get_setting('linkedin_url')) ?>" target="_blank" rel="noopener">in LinkedIn</a>
          <?php endif; ?>
        </div>
      </div>
      <div class="seal-wrap">
        <div class="stamp">
          <svg viewBox="0 0 240 240">
            <defs>
              <path id="circlePath" d="M 120,120 m -95,0 a 95,95 0 1,1 190,0 a 95,95 0 1,1 -190,0" />
            </defs>
            <circle cx="120" cy="120" r="112" fill="none" stroke="#A32638" stroke-width="2"/>
            <circle cx="120" cy="120" r="86" fill="none" stroke="#A32638" stroke-width="1.5"/>
            <circle cx="120" cy="120" r="68" fill="none" stroke="#A32638" stroke-width="1.2" stroke-dasharray="2 4"/>
            <text fill="#A32638" font-family="IBM Plex Mono, monospace" font-size="12.3" font-weight="700" letter-spacing="3">
              <textPath href="#circlePath" startOffset="0%"><?= e(get_setting('stamp_ring_text')) ?></textPath>
            </text>
            <text x="120" y="112" text-anchor="middle" fill="#A32638" font-family="Source Serif 4, serif" font-size="30" font-weight="700"><?= e(get_setting('stamp_years', '11+')) ?></text>
            <text x="120" y="134" text-anchor="middle" fill="#A32638" font-family="IBM Plex Mono, monospace" font-size="10.5" letter-spacing="2">YEARS SERVICE</text>
            <text x="120" y="152" text-anchor="middle" fill="#A32638" font-family="IBM Plex Mono, monospace" font-size="9" letter-spacing="1.5">IT PROFESSIONAL</text>
          </svg>
        </div>
      </div>
    </div>
  </section>

  <!-- ABOUT STRIP -->
  <section class="about-strip">
    <div class="wrap">
      <div class="about-cols reveal">
        <?php foreach ($heroStats as $s): ?>
          <div><div class="num"><?= e($s['num']) ?></div><div class="lbl"><?= e($s['label']) ?></div></div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- SPECIAL ACHIEVEMENT SLIDER — panels loaded from the achievement_slides table -->
  <section class="honour-section" id="honour">
    <div class="wrap">
      <div class="honour-slider reveal">
        <div class="honour-track" id="honourTrack">
          <?php foreach ($slides as $si => $sl): ?>
          <div class="honour-panel">
            <div class="medal">
              <svg viewBox="0 0 150 190"><?= $sl['medalSvg'] ?></svg>
            </div>
            <div class="honour-content">
              <div class="honour-eyebrow"><?= e($sl['eyebrow']) ?></div>
              <h2><?= e($sl['title']) ?></h2>
              <?php if ($sl['subHeading']): ?><div class="honour-sub"><?= e($sl['subHeading']) ?></div><?php endif; ?>
              <?= $sl['bodyHtml'] ?>
              <?php if (!empty($sl['tags'])): ?>
              <div class="honour-courses">
                <?php foreach ($sl['tags'] as $tag): ?><span><?= e($tag) ?></span><?php endforeach; ?>
              </div>
              <?php endif; ?>
              <div class="honour-actions">
                <?php if ($sl['buttonText']): ?>
                  <?php if ($sl['buttonType'] === 'modal'): ?>
                    <button class="btn btn-primary view-honour-badge-btn" type="button"
                      data-cert-image="<?= e($sl['certImage']) ?>" data-cert-pdf="<?= e($sl['certPdf']) ?>"
                      data-cert-title="<?= e($sl['title']) ?>" data-cert-issuer="<?= e($sl['subHeading']) ?>"
                      onclick="openHonourModal(this)"><?= e($sl['buttonText']) ?></button>
                  <?php else: ?>
                    <a class="btn btn-primary" href="<?= e($sl['buttonUrl']) ?>"><?= e($sl['buttonText']) ?></a>
                  <?php endif; ?>
                <?php endif; ?>
                <?php if ($sl['secondaryText']): ?>
                  <a class="text-link" href="<?= e($sl['secondaryUrl']) ?>" target="_blank" rel="noopener"><?= e($sl['secondaryText']) ?></a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <button class="honour-nav prev" id="honourPrev" type="button" aria-label="Previous achievement">‹</button>
        <button class="honour-nav next" id="honourNext" type="button" aria-label="Next achievement">›</button>
        <div class="honour-dots" id="honourDots">
          <?php foreach ($slides as $si => $sl): ?>
            <button class="dot<?= $si === 0 ? ' active' : '' ?>" type="button" data-slide="<?= $si ?>" aria-label="Show achievement <?= $si + 1 ?>"></button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- EXPERIENCE : FILE MOVEMENT REGISTER -->
  <section id="experience">
    <div class="wrap">
      <div class="section-head reveal">
        <div class="eyebrow">Service Record</div>
        <h2>Service Records - Experiences</h2>
        <p>A decade-plus career threaded through government IT programmes — read top to bottom, like a file passing from desk to desk.</p>
      </div>

      <div class="register reveal">
        <div class="register-head-row">
          <div>Sl.</div><div>Period</div><div>Post &amp; Office</div><div>Status</div>
        </div>
        <div id="registerMount"></div>
      </div>
    </div>
  </section>

  <!-- SKILLS -->
  <section id="skills">
    <div class="wrap">
      <div class="section-head reveal">
        <div class="eyebrow">Core Competencies</div>
        <h2>Areas of Practice</h2>
        <p>Classified by function — from policy and procurement to the emerging-tech work now shaping AI-in-governance.</p>
      </div>

      <div class="tag-groups reveal">
        <div class="tag-group">
          <h4>Consulting &amp; Programme Management</h4>
          <div class="tag-list">
            <span class="tag">e-Governance Consulting</span>
            <span class="tag">Techno-Program Management</span>
            <span class="tag">Bid Process (RFP/DPR/SNIQ/SRS)</span>
            <span class="tag">IT Procurement &amp; Vendor Mgmt.</span>
            <span class="tag">Policy Research &amp; Development</span>
            <span class="tag">NeSDA / NCeG Assessments</span>
            <span class="tag">Stakeholder Coordination</span>
          </div>
        </div>
        <div class="tag-group">
          <h4>Delivery &amp; Technology</h4>
          <div class="tag-list">
            <span class="tag">Capacity Building &amp; Training</span>
            <span class="tag">MIS Administration &amp; Monitoring</span>
            <span class="tag">AI in Governance</span>
            <span class="tag">Data Analysis &amp; Visualization</span>
            <span class="tag">Website &amp; CMS Management</span>
            <span class="tag">eOffice (Master Trainer)</span>
            <span class="tag">eHospital (Certified)</span>
            <span class="tag">Six Sigma — Green Belt</span>
          </div>
        </div>
      </div>

      <div style="margin-top:34px;" class="reveal">
        <h4 style="font-family:var(--mono);font-size:11px;text-transform:uppercase;letter-spacing:0.08em;color:var(--seal);margin-bottom:14px;font-weight:700;">Documentation &amp; Technical Toolkit</h4>
        <div class="tag-list">
          <span class="tag">RFP · DPR · SRS · SNIQ</span>
          <span class="tag">Concept Note · BoQ · BoM</span>
          <span class="tag">SFC Format Proposals</span>
          <span class="tag">MoU · SOP · Policy Drafts</span>
          <span class="tag">HTML / CSS</span>
          <span class="tag">C / C++ · MySQL</span>
          <span class="tag">Drupal · WordPress · CMS</span>
          <span class="tag">Adobe Photoshop · Canva</span>
        </div>
      </div>
    </div>
  </section>

  <!-- CERTIFICATIONS -->
  <section id="certifications">
    <div class="wrap">
      <div class="section-head reveal">
        <div class="eyebrow">Certifications on File</div>
        <h2>Certifications &amp; Professional Courses</h2>
        <p>Every certification on record — in AI &amp; emerging technology, project &amp; business management, and public-sector platforms. Click any card to open the certificate.</p>
      </div>

      <div class="cert-tally reveal" id="certTally">Showing <?= min(9, count($certs)) ?> of <?= count($certs) ?> certifications on file</div>

      <div class="cert-grid reveal" id="certGrid"></div>
      <div class="cert-pagination" id="certPagination"></div>
    </div>
  </section>

  <!-- CERTIFICATE VIEWER MODAL -->
  <div class="cert-modal" id="certModal" role="dialog" aria-modal="true" aria-label="Document viewer">
    <button class="cert-modal-close" id="certModalClose" aria-label="Close">✕</button>
    <button class="cert-modal-nav prev" id="certModalPrev" aria-label="Previous certificate">‹</button>
    <button class="cert-modal-nav next" id="certModalNext" aria-label="Next certificate">›</button>
    <div class="cert-modal-inner">
      <div class="cert-modal-frame"><img id="certModalImg" alt=""></div>
      <div class="cert-modal-caption">
        <h4 id="certModalTitle"></h4>
        <div class="iss" id="certModalIssuer"></div>
        <div class="cert-modal-count" id="certModalCount"></div>
        <div class="cert-modal-actions">
          <button type="button" class="cert-modal-back hidden" id="certModalBack">← Back to course list</button>
          <a class="cert-modal-download" id="certModalDownload" download>⬇ Download PDF</a>
        </div>
        <div class="note">Preview generated from CV record — upload the original document to replace this image.</div>
      </div>
    </div>
  </div>

  <!-- COURSE LIST MODAL (for bundled multi-course certificates, e.g. Coursera specializations) -->
  <div class="cert-list-modal" id="certListModal" role="dialog" aria-modal="true" aria-label="Course list">
    <div class="cert-list-inner">
      <div class="cert-list-head">
        <button class="cert-list-close" id="certListClose" aria-label="Close">✕</button>
        <h4 id="certListTitle"></h4>
        <div class="iss" id="certListIssuer"></div>
      </div>
      <div class="cert-list-body" id="certListMount"></div>
    </div>
  </div>

  <!-- ACHIEVEMENTS -->
  <section id="achievements">
    <div class="wrap">
      <div class="section-head reveal">
        <div class="eyebrow">Notification</div>
        <h2>Key Achievements &amp; Highlights</h2>
      </div>

      <div class="gazette reveal">
        <div class="gazette-title">In the matter of professional record</div>
        <div class="gazette-sub">Notice of Achievements</div>
        <hr>
        <ol class="notice-list">
          <?php foreach ($notices as $n): ?>
            <li><?= e($n) ?></li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>
  </section>

  <!-- EDUCATION -->
  <section id="education">
    <div class="wrap">
      <div class="section-head reveal">
        <div class="eyebrow">Educational Credentials</div>
        <h2>Education</h2>
      </div>

      <div class="edu-line reveal" id="eduMount"></div>
    </div>
  </section>

  <?php if (!empty($posts) || get_setting('linkedin_url')): ?>
  <!-- LATEST POSTS / UPDATES -->
  <section id="posts">
    <div class="wrap">
      <div class="section-head reveal">
        <div class="eyebrow">From the Field</div>
        <h2>Latest Updates</h2>
        <p>
          Recent posts and notes.
          <?php if (get_setting('linkedin_url')): ?>
            Follow along on <a href="<?= e(get_setting('linkedin_url')) ?>" target="_blank" rel="noopener">LinkedIn ↗</a> for more.
          <?php endif; ?>
        </p>
      </div>

      <?php if (empty($posts)): ?>
        <p class="muted" style="color:var(--ink-soft); font-size:14px;">No posts added yet — check back soon.</p>
      <?php else: ?>
      <div class="post-grid reveal">
        <?php foreach ($posts as $p): ?>
          <?php if (!empty($p['embed_html'])): ?>
            <div class="post-card post-card-embed"><?= $p['embed_html'] ?></div>
          <?php else: ?>
            <a class="post-card" href="<?= e($p['url'] ?: '#') ?>" target="_blank" rel="noopener">
              <?php if ($p['published_at']): ?>
                <div class="post-date"><?= e(date('d M Y', strtotime($p['published_at']))) ?></div>
              <?php endif; ?>
              <h4><?= e($p['title']) ?></h4>
              <?php if ($p['snippet']): ?><p><?= e($p['snippet']) ?></p><?php endif; ?>
              <?php if ($p['url']): ?><span class="post-link">Read more ↗</span><?php endif; ?>
            </a>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>
</main>

<!-- CONTACT / CLOSING -->
<section class="closing" id="contact" style="border-top:none;">
  <div class="wrap">
    <div class="eyebrow">For Further Correspondence</div>
    <h2>Let's work on the next digital-governance programme.</h2>
    <p class="lede">Open to consulting engagements, e-Governance programmes and digital-transformation initiatives across government and public-sector organisations.</p>

    <div class="contact-cards" style="margin-top:36px;">
      <a class="contact-card" href="mailto:<?= e(get_setting('contact_email')) ?>">
        <span class="k">Email</span> <?= e(get_setting('contact_email')) ?>
      </a>
      <a class="contact-card" href="tel:<?= e(get_setting('contact_phone')) ?>">
        <span class="k">Phone</span> <?= e(get_setting('contact_phone')) ?>
      </a>
      <a class="contact-card" href="tel:<?= e(get_setting('contact_whatsapp')) ?>">
        <span class="k">WhatsApp</span> <?= e(get_setting('contact_whatsapp')) ?>
      </a>
      <?php if (get_setting('linkedin_url')): ?>
      <a class="contact-card" href="<?= e(get_setting('linkedin_url')) ?>" target="_blank" rel="noopener">
        <span class="k">LinkedIn</span> View profile ↗
      </a>
      <?php endif; ?>
      <div class="contact-card">
        <span class="k">Location</span> <?= e(get_setting('contact_location')) ?>
      </div>
    </div>

    <div class="sign-block">
      <div>
        <div class="sign-name"><?= e(get_setting('sign_name')) ?></div>
        <div class="sign-sub"><?= e(get_setting('sign_sub')) ?></div>
      </div>
      <a href="#home" class="back-top">↑ Back to top</a>
    </div>
  </div>
</section>

<footer class="foot">
  <div class="wrap">
    <p>© <?= date('Y') ?> <?= e(get_setting('sign_name')) ?>. Dossier compiled for professional reference.</p>
    <a href="mailto:<?= e(get_setting('contact_email')) ?>"><?= e(get_setting('contact_email')) ?></a>
  </div>
</footer>


<script>
  // mobile nav toggle
  const navToggle = document.getElementById('navToggle');
  const navLinks = document.getElementById('navLinks');
  navToggle.addEventListener('click', () => navLinks.classList.toggle('open'));
  navLinks.querySelectorAll('a').forEach(a => a.addEventListener('click', () => navLinks.classList.remove('open')));

  // scroll reveal
  const revealEls = document.querySelectorAll('.reveal');
  const io = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if(e.isIntersecting){ e.target.classList.add('in'); io.unobserve(e.target); }
    });
  }, { threshold: 0.12 });
  revealEls.forEach(el => io.observe(el));

  // ===== CERTIFICATIONS DATA (loaded from the database) =====
  const CERTS = <?php echo json_encode($certs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

  // Build a certificate-styled placeholder image (SVG data URI) until real scans are supplied
  function placeholderCertSVG(cert){
    const w = 760, h = 560;
    const wrap = (text, max) => {
      const words = text.split(' ');
      const lines = []; let line = '';
      words.forEach(word => {
        const test = line ? line + ' ' + word : word;
        if(test.length > max){ lines.push(line); line = word; } else { line = test; }
      });
      if(line) lines.push(line);
      return lines;
    };
    const titleLines = wrap(cert.title, 34);
    const titleTspans = titleLines.map((l,i) => `<tspan x="${w/2}" dy="${i===0?0:34}">${escXml(l)}</tspan>`).join('');
    return "data:image/svg+xml;utf8," + encodeURIComponent(`
      <svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}">
        <rect width="${w}" height="${h}" fill="#FBF9F3"/>
        <rect x="18" y="18" width="${w-36}" height="${h-36}" fill="none" stroke="#B08D3F" stroke-width="2"/>
        <rect x="28" y="28" width="${w-56}" height="${h-56}" fill="none" stroke="#12233F" stroke-width="1"/>
        <text x="${w/2}" y="90" text-anchor="middle" fill="#A32638" font-family="IBM Plex Mono, monospace" font-size="12" letter-spacing="5">CERTIFICATE OF COMPLETION</text>
        <circle cx="${w/2}" cy="150" r="30" fill="none" stroke="#A32638" stroke-width="1.5"/>
        <text x="${w/2}" y="156" text-anchor="middle" fill="#A32638" font-family="Source Serif 4, serif" font-size="20" font-weight="700">PD</text>
        <text x="${w/2}" y="230" text-anchor="middle" fill="#12233F" font-family="Source Serif 4, serif" font-size="26" font-weight="700">${titleTspans}</text>
        <text x="${w/2}" y="${330 + titleLines.length*8}" text-anchor="middle" fill="#4A473F" font-family="Public Sans, sans-serif" font-size="14">${escXml(cert.issuer)}</text>
        <text x="${w/2}" y="${360 + titleLines.length*8}" text-anchor="middle" fill="#A32638" font-family="IBM Plex Mono, monospace" font-size="13" font-weight="700">${escXml(cert.year)}${cert.courses ? " · " + escXml(cert.courses) : ""}</text>
        <text x="${w/2}" y="${h-46}" text-anchor="middle" fill="#B08D3F" font-family="IBM Plex Mono, monospace" font-size="10" letter-spacing="2">AWARDED TO PRANGSHU DEB</text>
        <text x="${w/2}" y="${h-26}" text-anchor="middle" fill="#8C97AC" font-family="IBM Plex Mono, monospace" font-size="9">PREVIEW · ORIGINAL SCAN PENDING UPLOAD</text>
      </svg>
    `);
  }
  function escXml(s){ return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

  // Build an experience-letter-styled placeholder (SVG data URI) until real letters are supplied
  function placeholderLetterSVG(exp){
    const w = 620, h = 800;
    const wrap = (text, max) => {
      const words = text.split(' ');
      const lines = []; let line = '';
      words.forEach(word => {
        const test = line ? line + ' ' + word : word;
        if(test.length > max){ lines.push(line); line = word; } else { line = test; }
      });
      if(line) lines.push(line);
      return lines;
    };
    const bodyLines = wrap(exp.letterBody, 62);
    const bodyTspans = bodyLines.map((l,i) => `<tspan x="70" dy="${i===0?0:22}">${escXml(l)}</tspan>`).join('');
    const orgLines = wrap(exp.org, 46);
    const orgTspans = orgLines.map((l,i) => `<tspan x="${w/2}" dy="${i===0?0:16}">${escXml(l)}</tspan>`).join('');
    return "data:image/svg+xml;utf8," + encodeURIComponent(`
      <svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}">
        <rect width="${w}" height="${h}" fill="#FBF9F3"/>
        <rect x="16" y="16" width="${w-32}" height="${h-32}" fill="none" stroke="#12233F" stroke-width="1.5"/>
        <text x="${w/2}" y="56" text-anchor="middle" fill="#12233F" font-family="Source Serif 4, serif" font-size="17" font-weight="700" letter-spacing="1">${escXml(exp.orgShort || "OFFICE OF THE EMPLOYER")}</text>
        <text x="${w/2}" y="76" text-anchor="middle" fill="#4A473F" font-family="IBM Plex Mono, monospace" font-size="9.5">${orgTspans}</text>
        <line x1="60" y1="98" x2="${w-60}" y2="98" stroke="#B08D3F" stroke-width="1.2"/>
        <text x="60" y="128" fill="#A32638" font-family="IBM Plex Mono, monospace" font-size="11" font-weight="700" letter-spacing="2">EXPERIENCE CERTIFICATE</text>
        <text x="60" y="152" fill="#8C97AC" font-family="IBM Plex Mono, monospace" font-size="10">Ref: PD/EXP/${String(exp.sl).padStart(2,'0')} &#160;&#160;&#183;&#160;&#160; Period: ${escXml(exp.period)}</text>
        <text x="60" y="192" fill="#1C1B19" font-family="Public Sans, sans-serif" font-size="13">To Whomsoever It May Concern,</text>
        <text x="70" y="222" fill="#1C1B19" font-family="Public Sans, sans-serif" font-size="13">${bodyTspans}</text>
        <text x="${w-70}" y="${h-140}" text-anchor="end" fill="#12233F" font-family="Source Serif 4, serif" font-style="italic" font-size="18">Authorised Signatory</text>
        <line x1="${w-230}" y1="${h-124}" x2="${w-70}" y2="${h-124}" stroke="#12233F" stroke-width="1"/>
        <text x="${w-70}" y="${h-106}" text-anchor="end" fill="#4A473F" font-family="IBM Plex Mono, monospace" font-size="9.5">${escXml(exp.orgShort || exp.org)}</text>
        <circle cx="110" cy="${h-120}" r="34" fill="none" stroke="#A32638" stroke-width="1.3" stroke-dasharray="2 3"/>
        <text x="110" y="${h-124}" text-anchor="middle" fill="#A32638" font-family="IBM Plex Mono, monospace" font-size="8" letter-spacing="1">OFFICE</text>
        <text x="110" y="${h-113}" text-anchor="middle" fill="#A32638" font-family="IBM Plex Mono, monospace" font-size="8" letter-spacing="1">SEAL</text>
        <text x="${w/2}" y="${h-40}" text-anchor="middle" fill="#8C97AC" font-family="IBM Plex Mono, monospace" font-size="9" letter-spacing="1.5">PREVIEW · ORIGINAL LETTER PENDING UPLOAD</text>
      </svg>
    `);
  }

  // Render certificate grid — paginated, 9 certifications per page
  const certGrid = document.getElementById('certGrid');
  const certPagination = document.getElementById('certPagination');
  const certTally = document.getElementById('certTally');
  const CERTS_PER_PAGE = 9;
  let certCurrentPage = 1;

  function renderCertGrid(){
    const totalPages = Math.max(1, Math.ceil(CERTS.length / CERTS_PER_PAGE));
    certCurrentPage = Math.min(Math.max(1, certCurrentPage), totalPages);
    const start = (certCurrentPage - 1) * CERTS_PER_PAGE;
    const pageCerts = CERTS.slice(start, start + CERTS_PER_PAGE);

    certGrid.innerHTML = '';
    pageCerts.forEach((cert) => {
      const i = CERTS.indexOf(cert);
      const isBundle = cert.subCerts && cert.subCerts.length;
      const card = document.createElement('button');
      card.type = 'button';
      card.className = 'cert-card' + (cert.highlight ? ' highlight' : '');
      card.setAttribute('aria-label', isBundle ? 'View course list — ' + cert.title : 'View certificate — ' + cert.title);
      card.innerHTML = `
        <div class="yr">${cert.year}</div>
        <h4>${cert.title}</h4>
        <div class="iss">${cert.issuer}</div>
        ${isBundle ? `<div class="multi-badge">${cert.subCerts.length} certificates</div>` : ''}
        <div class="view-hint">${isBundle ? 'View course list' : 'View certificate'}</div>
      `;
      card.addEventListener('click', () => openCertModal(i));
      certGrid.appendChild(card);
    });

    const shownCount = pageCerts.length;
    certTally.textContent = totalPages > 1
      ? `Showing ${shownCount} of ${CERTS.length} certifications on file — page ${certCurrentPage} of ${totalPages}`
      : `Showing ${shownCount} of ${CERTS.length} certifications on file`;

    renderCertPagination(totalPages);
    certGrid.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function renderCertPagination(totalPages){
    certPagination.innerHTML = '';
    if (totalPages <= 1) return;

    const makeBtn = (label, page, opts = {}) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'cert-page-btn' + (opts.nav ? ' nav' : '') + (opts.active ? ' active' : '');
      btn.textContent = label;
      if (opts.disabled) btn.disabled = true;
      else btn.addEventListener('click', () => { certCurrentPage = page; renderCertGrid(); });
      return btn;
    };

    certPagination.appendChild(makeBtn('← Prev', certCurrentPage - 1, { nav: true, disabled: certCurrentPage <= 1 }));
    for (let p = 1; p <= totalPages; p++) {
      certPagination.appendChild(makeBtn(String(p), p, { active: p === certCurrentPage }));
    }
    certPagination.appendChild(makeBtn('Next →', certCurrentPage + 1, { nav: true, disabled: certCurrentPage >= totalPages }));
  }

  renderCertGrid();

  // ===== EXPERIENCE LETTER DATA (mirrors File Movement Register) =====
  const EXPERIENCES = <?php echo json_encode($experience, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

  // Render the File Movement Register from EXPERIENCES
  const registerMount = document.getElementById('registerMount');
  function renderRegister(){
    registerMount.innerHTML = '';
    EXPERIENCES.forEach((exp, i) => {
      const row = document.createElement('div');
      row.className = 'file-row';
      row.dataset.index = i;
      row.tabIndex = 0;
      row.setAttribute('role', 'button');
      row.setAttribute('aria-label', 'View experience letter — ' + exp.title);
      const statusClass = exp.status === 'Active' ? '' : ' closed';
      row.innerHTML = `
        <div class="sl">${String(i+1).padStart(2,'0')}</div>
        <div class="period">${exp.period.replace(' – ', ' —<br>')}</div>
        <div class="role">
          <h3>${exp.title}</h3>
          <div class="org">${exp.org}</div>
          <ul>${exp.bullets.map(b => `<li>${b}</li>`).join('')}</ul>
          <div class="view-hint">View experience letter</div>
        </div>
        <div class="status"><span class="status-badge${statusClass}">${exp.status}</span></div>
      `;
      row.addEventListener('click', () => openExpModal(i));
      row.addEventListener('keydown', (e) => {
        if(e.key === 'Enter' || e.key === ' '){ e.preventDefault(); openExpModal(i); }
      });
      registerMount.appendChild(row);
    });
  }
  renderRegister();

  // ===== GENERIC DOCUMENT MODAL (used for both certificates and experience letters) =====
  const certModal = document.getElementById('certModal');
  const certModalImg = document.getElementById('certModalImg');
  const certModalTitle = document.getElementById('certModalTitle');
  const certModalIssuer = document.getElementById('certModalIssuer');
  const certModalCount = document.getElementById('certModalCount');
  const certModalNote = document.querySelector('.cert-modal-caption .note');
  const certModalDownload = document.getElementById('certModalDownload');
  let certIndex = 0;
  let activeItems = CERTS;
  let activeImgFn = placeholderCertSVG;
  let activeCaptionFn = (c) => ({ title: c.title, issuer: c.issuer + (c.courses ? " · " + c.courses : "") + " · " + c.year });
  let activeLabel = "certificate";
  let activeBackFn = null;
  const certModalBack = document.getElementById('certModalBack');


  function openDocModal(items, i, imgFn, captionFn, label, backFn){
    activeItems = items; activeImgFn = imgFn; activeCaptionFn = captionFn; activeLabel = label;
    activeBackFn = backFn || null;
    certIndex = i;
    renderDocModal();
    certModal.classList.add('open');
    document.body.style.overflow = 'hidden';
    document.getElementById('certModalClose').focus();
  }
  function renderDocModal(){
    const item = activeItems[certIndex];
    const cap = activeCaptionFn(item);
    const isReal = !!item.letterImage || !!item.certImage;
    certModalImg.src = item.letterImage || item.certImage || activeImgFn(item);
    certModalImg.alt = cap.title + " " + activeLabel;
    certModalTitle.textContent = cap.title;
    certModalIssuer.textContent = cap.issuer;
    certModalCount.textContent = (certIndex+1) + " / " + activeItems.length;
    if(certModalNote){
      certModalNote.textContent = isReal
        ? "Original document."
        : "Preview generated from CV record — upload the original document to replace this image.";
    }
    certModalBack.classList.toggle('hidden', !activeBackFn);
    const pdfUrl = item.letterPdf || item.certPdf;
    if(pdfUrl){
      const isCertDownload = (activeLabel === "certificate" || activeLabel === "badge certificate");
      const isServiceRecordDownload = (activeLabel === "experience letter");
      let downloadHref = pdfUrl;
      if(isCertDownload){
        downloadHref = "download.php?type=certificate&path=" + encodeURIComponent(pdfUrl) + "&label=" + encodeURIComponent(cap.title);
      } else if(isServiceRecordDownload){
        downloadHref = "download.php?type=service_record&path=" + encodeURIComponent(pdfUrl) + "&label=" + encodeURIComponent(cap.title);
      }
      certModalDownload.href = downloadHref;
      const fileLabel = (cap.title || 'document').replace(/[^\w\-]+/g, '-').replace(/-+/g,'-').toLowerCase();
      certModalDownload.setAttribute('download', fileLabel + '.pdf');
      certModalDownload.classList.remove('hidden');
      certModalDownload.textContent = '⬇ Download PDF';
    } else {
      certModalDownload.classList.add('hidden');
    }
  }
  function closeDocModal(){
    certModal.classList.remove('open');
    document.body.style.overflow = '';
    activeBackFn = null;
  }
  certModalBack.addEventListener('click', () => { const fn = activeBackFn; closeDocModal(); if(fn) fn(); });
  document.getElementById('certModalClose').addEventListener('click', closeDocModal);
  document.getElementById('certModalPrev').addEventListener('click', () => { certIndex = (certIndex - 1 + activeItems.length) % activeItems.length; renderDocModal(); });
  document.getElementById('certModalNext').addEventListener('click', () => { certIndex = (certIndex + 1) % activeItems.length; renderDocModal(); });
  certModal.addEventListener('click', (e) => { if(e.target === certModal) closeDocModal(); });
  document.addEventListener('keydown', (e) => {
    if(!certModal.classList.contains('open')) return;
    if(e.key === 'Escape') closeDocModal();
    if(e.key === 'ArrowLeft') document.getElementById('certModalPrev').click();
    if(e.key === 'ArrowRight') document.getElementById('certModalNext').click();
  });

  // ===== COURSE LIST MODAL (for bundled multi-course certificates) =====
  const certListModal = document.getElementById('certListModal');
  const certListTitle = document.getElementById('certListTitle');
  const certListIssuer = document.getElementById('certListIssuer');
  const certListMount = document.getElementById('certListMount');

  function openCertListModal(i){
    const cert = CERTS[i];
    certListTitle.textContent = cert.title;
    certListIssuer.textContent = cert.issuer + " · " + cert.year + " · " + cert.subCerts.length + " certificates";
    certListMount.innerHTML = '';
    cert.subCerts.forEach((sub, si) => {
      const row = document.createElement('button');
      row.type = 'button';
      row.className = 'cert-list-row';
      row.innerHTML = `
        <span class="n">${String(si+1).padStart(2,'0')}</span>
        <span class="t">${sub.title}</span>
        <span class="hint">View →</span>
      `;
      row.addEventListener('click', () => {
        closeCertListModal();
        openDocModal(cert.subCerts, si, placeholderCertSVG,
          (c) => ({ title: c.title, issuer: (c.issuer || cert.issuer) + " · " + (c.year || cert.year) }),
          "certificate",
          () => openCertListModal(i));
      });
      certListMount.appendChild(row);
    });
    certListModal.classList.add('open');
    document.body.style.overflow = 'hidden';
    document.getElementById('certListClose').focus();
  }
  function closeCertListModal(){
    certListModal.classList.remove('open');
    document.body.style.overflow = '';
  }
  document.getElementById('certListClose').addEventListener('click', closeCertListModal);
  certListModal.addEventListener('click', (e) => { if(e.target === certListModal) closeCertListModal(); });
  document.addEventListener('keydown', (e) => {
    if(!certListModal.classList.contains('open')) return;
    if(e.key === 'Escape') closeCertListModal();
  });

  function openCertModal(i){
    const cert = CERTS[i];
    if(cert.subCerts && cert.subCerts.length){
      openCertListModal(i);
      return;
    }
    openDocModal(CERTS, i, placeholderCertSVG,
      (c) => ({ title: c.title, issuer: c.issuer + (c.courses ? " · " + c.courses : "") + " · " + c.year }),
      "certificate");
  }
  function openExpModal(i){
    openDocModal(EXPERIENCES, i, placeholderLetterSVG,
      (e) => ({ title: e.title, issuer: e.org + " · " + e.period }),
      "experience letter");
  }

  // ===== EDUCATION DATA (marksheet / degree scans) =====
  const EDUCATION = <?php echo json_encode($education, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

  const eduMount = document.getElementById('eduMount');
  function renderEducation(){
    eduMount.innerHTML = '';
    EDUCATION.forEach((edu, i) => {
      const item = document.createElement('div');
      item.className = 'edu-item clickable';
      item.tabIndex = 0;
      item.setAttribute('role', 'button');
      item.setAttribute('aria-label', 'View document — ' + edu.title);
      item.innerHTML = `
        <div class="yr">${edu.yr}</div>
        <h4>${edu.title}</h4>
        <div class="inst">${edu.inst}</div>
        
      `;
      item.addEventListener('click', () => openEduModal(i));
      item.addEventListener('keydown', (e) => {
        if(e.key === 'Enter' || e.key === ' '){ e.preventDefault(); openEduModal(i); }
      });
      eduMount.appendChild(item);
    });
  }
  renderEducation();
  function openEduModal(i){
    openDocModal(EDUCATION, i, placeholderCertSVG,
      (e) => ({ title: e.title, issuer: e.inst.replace(/&amp;/g, '&') }),
      "document");
  }

  // ===== SPECIAL ACHIEVEMENT SLIDER =====
  const honourTrack = document.getElementById('honourTrack');
  const honourPrevBtn = document.getElementById('honourPrev');
  const honourNextBtn = document.getElementById('honourNext');
  const honourDots = document.querySelectorAll('#honourDots .dot');
  if(honourTrack && honourDots.length){
    let honourSlide = 0;
    const honourTotal = honourDots.length;
    function goToHonourSlide(i){
      honourSlide = (i + honourTotal) % honourTotal;
      honourTrack.style.transform = `translateX(-${honourSlide * 100}%)`;
      honourDots.forEach((d, di) => d.classList.toggle('active', di === honourSlide));
    }
    if(honourPrevBtn) honourPrevBtn.addEventListener('click', () => goToHonourSlide(honourSlide - 1));
    if(honourNextBtn) honourNextBtn.addEventListener('click', () => goToHonourSlide(honourSlide + 1));
    honourDots.forEach((dot, di) => dot.addEventListener('click', () => goToHonourSlide(di)));
    // Swipe support
    let touchStartX = null;
    honourTrack.addEventListener('touchstart', (e) => { touchStartX = e.touches[0].clientX; }, { passive:true });
    honourTrack.addEventListener('touchend', (e) => {
      if(touchStartX === null) return;
      const dx = e.changedTouches[0].clientX - touchStartX;
      if(Math.abs(dx) > 40) goToHonourSlide(honourSlide + (dx < 0 ? 1 : -1));
      touchStartX = null;
    }, { passive:true });
  }

  // Special Achievement "modal" buttons (e.g. "View Badge Certificate →") open the
  // document viewer using the cert image/pdf stored on that achievement_slides row —
  // each such record is intentionally kept OUT of CERTS, so it never appears in the
  // Certifications grid; it's only reachable from its Special Achievement panel.
  function openHonourModal(btn){
    const record = {
      title: btn.dataset.certTitle,
      issuer: btn.dataset.certIssuer || '',
      certImage: btn.dataset.certImage || null,
      certPdf: btn.dataset.certPdf || null,
    };
    openDocModal([record], 0, placeholderCertSVG,
      (c) => ({ title: c.title, issuer: c.issuer }),
      "badge certificate");
  }
</script>

</body>
</html>
