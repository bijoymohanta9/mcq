<?php
    ob_start();
    $filepath = realpath(dirname(__FILE__));
    include_once ($filepath . '/lib/Session.php');
    Session::init();

    // ইউজার ইতোমধ্যে লগইন করা থাকলে তাকে exam.php-তে পাঠিয়ে দেওয়া হবে
    if (Session::get("login") == true) {
        header("Location: exam.php");
        exit();
    }

    // সার্কুলার ফেচ করার জন্য Exam ক্লাস যুক্ত করা হলো
    include_once ($filepath . '/classes/Exam.php');
    $exm = new Exam();
    $homeCirculars = $exm->getActiveCirculars(null);
    $whatsapp_no = "8801954819285";
?>

<!doctype html>
<html lang="bn">
<head>
  <link rel="icon" type="image/png" href="img/jobsheba_icon.png">
<meta charset="utf8mb4">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<!-- Open Graph / WhatsApp Link Preview -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="JobSheba">
<meta property="og:url" content="https://www.jobsheba.com/">
<meta property="og:title" content="JobSheba | Smart Job Preparation, Model Tests & A-Z Application Support">
<meta property="og:description" content="বিসিএস, শিক্ষক নিবন্ধন, প্রাথমিক সহকারী শিক্ষক, ব্যাংক জবস ও সাব অ্যাসিস্ট্যান্ট ইঞ্জিনিয়ার পরীক্ষার মডেল টেস্ট এবং সরকারি চাকরির A-Z আবেদন সহায়তা।">
<meta property="og:image" content="https://www.jobsheba.com/img/washare.jpg">
<meta property="og:image:secure_url" content="https://www.jobsheba.com/img/washare.jpg">
<meta property="og:image:type" content="image/jpeg">

<title>Online Exam System | Smart Job Preparation & Model Tests</title>
<link rel="icon" type="image/png" href="img/washareimg.jpeg">
<meta name="description" content="বিসিএস, শিক্ষক নিবন্ধন, প্রাথমিক সহকারী শিক্ষক, ব্যাংক জবস ও সাব অ্যাসিস্ট্যান্ট ইঞ্জিনিয়ার পরীক্ষার মডেল টেস্ট, Job Preparation এবং A-Z Online Application Support।">

<!-- Tailwind CSS CDN -->
<script src="https://cdn.tailwindcss.com"></script>
<!-- Google Font: Noto Sans Bengali -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script>
  tailwind.config = {
    theme: {
      extend: {
        fontFamily: {
          sans: ['"Inter"', '"Noto Sans Bengali"', 'system-ui', 'sans-serif'],
        }
      }
    }
  };
</script>

<script>
  (function () {
    try {
      const saved = localStorage.getItem('oes-theme');
      const systemDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
      document.documentElement.dataset.theme = saved || (systemDark ? 'dark' : 'light');
    } catch (e) {
      document.documentElement.dataset.theme = 'light';
    }
  })();
</script>
<style>
  :root{
    box-sizing:border-box;
    padding-top:env(safe-area-inset-top,0px);
    padding-bottom:env(safe-area-inset-bottom,0px);
    color-scheme:light;
    --brand:#087f5b;
    --brand-dark:#065f46;
    --navy:#0b1b2b;
    --page:#f4f7f8;
    --surface:#ffffff;
    --surface-soft:#f8fafc;
    --ink:#172b3a;
    --muted:#64748b;
    --line:#e2e8f0;
  }
  html{scroll-behavior:smooth;scroll-padding-top:calc(env(safe-area-inset-top,0px) + 84px);}
  body{background:var(--page);color:var(--ink);overflow-x:hidden;font-family:Inter,"Noto Sans Bengali",system-ui,sans-serif;}
  *:focus-visible{outline:2px solid #10b981;outline-offset:3px;border-radius:6px;}
  ::selection{background:rgba(16,185,129,.2);color:inherit;}

  .ic{fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none;}
  .dots{background-image:radial-gradient(#fff 1px,transparent 1px);background-size:16px 16px;}

  /* ---------- page loader ---------- */
  #loader{position:fixed;inset:0;z-index:200;background:#fff;display:flex;align-items:center;justify-content:center;animation:loaderOut .5s ease .9s forwards;}
  #loader .ring{width:46px;height:46px;border-radius:9999px;border:4px solid #e0e7ff;border-top-color:#4f46e5;animation:spin .8s linear infinite;}
  @keyframes spin{to{transform:rotate(360deg)}}
  @keyframes loaderOut{to{opacity:0;visibility:hidden;pointer-events:none}}

  /* ---------- header ---------- */
  #progress{position:absolute;left:0;bottom:-1px;height:3px;width:100%;background:linear-gradient(90deg,#4f46e5,#f59e0b);transform:scaleX(0);transform-origin:left;}
  #header.scrolled{box-shadow:0 8px 24px -12px rgba(15,23,42,.25);}
  .navlink{position:relative;}
  .navlink::after{content:'';position:absolute;left:12px;right:12px;bottom:4px;height:2px;border-radius:2px;background:#4f46e5;transform:scaleX(0);transition:transform .3s;}
  .navlink:hover::after{transform:scaleX(1);}
  .join-btn{animation:ring 2.2s infinite;}
  @keyframes ring{0%{box-shadow:0 0 0 0 rgba(79,70,229,.5)}70%{box-shadow:0 0 0 12px rgba(79,70,229,0)}100%{box-shadow:0 0 0 0 rgba(79,70,229,0)}}
  .wa-pulse{animation:waring 2.2s infinite;}
  @keyframes waring{0%{box-shadow:0 0 0 0 rgba(16,185,129,.5)}70%{box-shadow:0 0 0 12px rgba(16,185,129,0)}100%{box-shadow:0 0 0 0 rgba(16,185,129,0)}}
  .shine{position:relative;overflow:hidden;}
  .shine::after{content:'';position:absolute;top:0;left:-70%;width:45%;height:100%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.55),transparent);transform:skewX(-20deg);transition:left .7s;}
  .shine:hover::after{left:130%;}

  /* hamburger */
  .burger span{display:block;height:2px;width:22px;background:#334155;border-radius:2px;transition:transform .35s,opacity .25s;}
  .burger.open span:nth-child(1){transform:translateY(7px) rotate(45deg);}
  .burger.open span:nth-child(2){opacity:0;}
  .burger.open span:nth-child(3){transform:translateY(-7px) rotate(-45deg);}
  #mnav{max-height:0;overflow:hidden;transition:max-height .45s ease;}
  #mnav.open{max-height:520px;}

  /* ---------- hero carousel ---------- */
  .slides{display:grid;}
  .slide{grid-area:1/1;opacity:0;visibility:hidden;transition:opacity .9s ease,visibility .9s;}
  .slide.active{opacity:1;visibility:visible;z-index:1;}
  .slide .a{opacity:0;transform:translateY(26px);}
  .slide.active .a{animation:up .8s cubic-bezier(.2,.7,.2,1) forwards;animation-delay:calc(var(--i,0)*130ms + 250ms);}
  .slide .card-in{opacity:0;transform:translateX(70px) scale(.96);}
  .slide.active .card-in{animation:up .9s cubic-bezier(.2,.7,.2,1) .35s forwards;}
  @keyframes up{to{opacity:1;transform:none}}
  .floaty{animation:float 5s ease-in-out infinite;}
  @keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
  .blob{position:absolute;border-radius:9999px;filter:blur(2px);animation:float 7s ease-in-out infinite;}
  .pbar{width:0;}
  .slide.active .pbar{animation:fillw 3s ease .8s forwards;}
  @keyframes fillw{to{width:var(--w)}}
  .opt{transition:background .4s,border-color .4s,color .4s;}
  .opt .tick{opacity:0;transform:scale(.4);transition:.4s;}
  .slide.solved .opt.ok{background:#ecfdf5;border-color:#10b981;color:#047857;}
  .slide.solved .opt.ok .tick{opacity:1;transform:scale(1);}
  .dot{width:10px;height:10px;border-radius:9999px;background:rgba(255,255,255,.4);position:relative;overflow:hidden;transition:width .4s;border:0;padding:0;cursor:pointer;}
  .dot.active{width:46px;}
  .dot i{position:absolute;inset:0;background:#fff;transform:scaleX(0);transform-origin:left;}
  .dot.active i{animation:dotfill 6s linear forwards;}
  #hero:hover .dot.active i{animation-play-state:paused;}
  @keyframes dotfill{to{transform:scaleX(1)}}

  /* ---------- ticker ---------- */
  .marquee{display:flex;width:max-content;animation:marq 32s linear infinite;}
  .marquee:hover{animation-play-state:paused;}
  @keyframes marq{to{transform:translateX(-50%)}}

  /* ---------- scroll reveal ---------- */
  .reveal{opacity:0;transform:translateY(28px);transition:opacity .7s ease,transform .7s cubic-bezier(.2,.7,.2,1);transition-delay:var(--d,0ms);}
  .reveal-l{transform:translateX(-46px);}
  .reveal-r{transform:translateX(46px);}
  .reveal.in{opacity:1;transform:none;}
  .uline{width:64px;height:4px;border-radius:9999px;background:linear-gradient(90deg,#4f46e5,#f59e0b);margin:10px auto 0;transform:scaleX(0);transition:transform .8s ease .2s;}
  .in .uline,.uline.in{transform:scaleX(1);}
  .pop{opacity:0;transform:translateY(22px);animation:up .6s ease forwards;animation-delay:var(--d,0ms);}

  /* ---------- course cards ---------- */
  .card-icon{transition:transform .5s;}
  .course-card:hover .card-icon{transform:rotate(-8deg) scale(1.12);}
  .tile:hover .tile-ic{transform:translateY(-4px) rotate(-6deg);}
  .tile-ic{transition:transform .35s;}

  /* ---------- bars & rings ---------- */
  .bar{width:0;transition:width 1.4s cubic-bezier(.2,.7,.2,1) .3s;}
  .in .bar{width:var(--w);}
  .ringp{stroke-dasharray:283;stroke-dashoffset:283;transition:stroke-dashoffset 1.8s ease .4s;}
  .in .ringp{stroke-dashoffset:calc(283 - 283 * var(--p));}
  .skel{background:linear-gradient(90deg,#e2e8f0 25%,#f1f5f9 50%,#e2e8f0 75%);background-size:200% 100%;animation:sk 1.6s linear infinite;}
  @keyframes sk{to{background-position:-200% 0}}

  /* ---------- steps ---------- */
  .stepline{transform:scaleX(0);transform-origin:left;transition:transform 1.4s ease .3s;}
  .in .stepline{transform:scaleX(1);}

  /* ---------- modals ---------- */
  #loginModal.show, #applyHelpModal.show{display:flex;}
  .modal-card{animation:pop .35s cubic-bezier(.2,.8,.2,1);}
  @keyframes pop{from{opacity:0;transform:translateY(20px) scale(.96)}to{opacity:1;transform:none}}

  /* ---------- toast & back to top ---------- */
  #toast{position:fixed;left:50%;bottom:calc(env(safe-area-inset-bottom,0px) + 24px);transform:translate(-50%,30px);opacity:0;transition:.35s;z-index:150;pointer-events:none;}
  #toast.show{transform:translate(-50%,0);opacity:1;}
  #toTop{position:fixed;right:18px;bottom:calc(env(safe-area-inset-bottom,0px) + 18px);z-index:90;transform:translateY(90px);transition:transform .35s;}
  #toTop.show{transform:none;}

  @media (prefers-reduced-motion:reduce){
    *,*::before,*::after{animation-duration:.01ms !important;animation-iteration-count:1 !important;transition-duration:.01ms !important;}
    .reveal,.slide .a,.slide .card-in,.pop{opacity:1;transform:none;}
    .dot.active i{animation:none !important;transform:scaleX(1);}
  }

  /* ---------- premium visual system ---------- */
  #header{background:rgba(255,255,255,.92);backdrop-filter:blur(18px);}
  .navlink{border-radius:12px;transition:background .2s,color .2s;}
  .navlink:hover{background:#ecfdf5;color:#047857;}
  .navlink::after{background:#10b981;}
  .join-btn{background:linear-gradient(135deg,#059669,#065f46)!important;animation:none;}
  .join-btn:hover{background:linear-gradient(135deg,#047857,#064e3b)!important;}
  .hero-signup{background:#fff!important;color:#065f46!important;}
  .hero-signup:hover{background:#ecfdf5!important;color:#064e3b!important;}
  #progress{background:linear-gradient(90deg,#10b981,#fbbf24);}
  .uline{background:linear-gradient(90deg,#059669,#fbbf24);}
  .course-card,.tile{box-shadow:0 8px 28px -22px rgba(15,23,42,.38);}
  .course-card:hover,.tile:hover{box-shadow:0 22px 44px -28px rgba(6,95,70,.42);}
  #hero{background:#0b1b2b;}
  .slide{min-height:490px;}
  .slide .card-in>div{border:1px solid rgba(255,255,255,.7);}
  .theme-toggle{width:40px;height:40px;display:inline-flex;align-items:center;justify-content:center;border:1px solid #dbe5e7;border-radius:999px;background:#f8fafc;color:#334155;transition:all .2s;flex:none;}
  .theme-toggle:hover{background:#ecfdf5;border-color:#a7f3d0;color:#047857;transform:translateY(-1px);}
  .theme-toggle svg{width:18px;height:18px;}
  .faq-item{background:var(--surface);border:1px solid var(--line);border-radius:16px;overflow:hidden;}
  .faq-item summary{list-style:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:16px;padding:18px 20px;font-weight:700;color:var(--ink);}
  .faq-item summary::-webkit-details-marker{display:none;}
  .faq-item summary:after{content:'+';font-size:22px;line-height:1;color:#059669;transition:transform .2s;}
  .faq-item[open] summary:after{content:'−';}
  .faq-item .faq-answer{padding:0 20px 18px;color:var(--muted);font-size:14px;line-height:1.8;}
  .section-kicker{display:inline-flex;align-items:center;gap:8px;color:#047857;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:999px;padding:6px 12px;font-size:12px;font-weight:800;}
  .hero-proof{display:flex;flex-wrap:wrap;gap:10px;margin-top:24px;}
  .hero-proof span{display:inline-flex;align-items:center;gap:7px;padding:8px 12px;border-radius:999px;background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.15);font-size:12px;color:#e2e8f0;}
  .hero-proof svg{color:#6ee7b7;}
  #loader{background:var(--surface);}
  #loader .ring{border-color:#d1fae5;border-top-color:#059669;}
  .marquee{animation-duration:38s;}
  .wa-pulse{animation:none;}
  .shine::after{opacity:.45;}
  .course-card{border-radius:20px;}
  .tile{border-radius:18px;}
  .course-card .card-icon{box-shadow:0 10px 24px rgba(15,23,42,.12);}
  .modal-card{border-radius:24px;}

  /* Social icons row in footer */
  .social-row{display:flex;flex-wrap:wrap;align-items:center;gap:10px;}
  .social-btn{
    width:32px;height:32px;border-radius:9999px;
    background:#1e293b;color:#cbd5e1;
    border:1px solid rgba(148,163,184,.2);
    display:inline-flex;align-items:center;justify-content:center;
    transition:all .2s ease;
  }
  .social-btn:hover{
    background:#059669;color:#ffffff;border-color:#10b981;
    transform:translateY(-1px);
  }
  .footer-support-mail{
    display:inline-flex;align-items:center;gap:6px;
    font-size:12px;color:#94a3b8;margin-left:4px;
    transition:color .2s ease;
  }
  .footer-support-mail:hover{color:#ffffff;}

  /* ---------- complete dark theme ---------- */
  html[data-theme="dark"]{color-scheme:dark;--page:#0b1220;--surface:#111c2d;--surface-soft:#172437;--ink:#e5edf5;--muted:#a5b4c5;--line:#29384b;}
  html[data-theme="dark"] body{background:var(--page);color:var(--ink);}
  html[data-theme="dark"] #loader{background:#0b1220;}
  html[data-theme="dark"] #header{background:rgba(12,22,36,.94)!important;border-color:#26364a!important;}
  html[data-theme="dark"] #header.scrolled{box-shadow:0 12px 30px -18px rgba(0,0,0,.85);}
  html[data-theme="dark"] #mnav{background:#111c2d!important;border-color:#29384b!important;}
  html[data-theme="dark"] .burger span{background:#dbeafe;}
  html[data-theme="dark"] .navlink:hover{background:#17382f;color:#6ee7b7;}
  html[data-theme="dark"] .theme-toggle{background:#1b2a3d;border-color:#34465d;color:#fbbf24;}
  html[data-theme="dark"] .theme-toggle:hover{background:#24384e;border-color:#10b981;color:#6ee7b7;}
  html[data-theme="dark"] .bg-white{background-color:#111c2d!important;}
  html[data-theme="dark"] .bg-white\/95{background-color:rgba(12,22,36,.94)!important;}
  html[data-theme="dark"] .bg-slate-50,html[data-theme="dark"] .bg-slate-100{background-color:#172437!important;}
  html[data-theme="dark"] .bg-indigo-50,html[data-theme="dark"] .bg-indigo-50\/40{background-color:#1b2940!important;}
  html[data-theme="dark"] .bg-emerald-50{background-color:#12352f!important;}
  html[data-theme="dark"] .bg-amber-50{background-color:#3b3020!important;}
  html[data-theme="dark"] .bg-rose-50{background-color:#3b222b!important;}
  html[data-theme="dark"] .text-slate-900,html[data-theme="dark"] .text-slate-800{color:#edf4fb!important;}
  html[data-theme="dark"] .text-slate-700{color:#d5e0eb!important;}
  html[data-theme="dark"] .text-slate-600{color:#b7c5d4!important;}
  html[data-theme="dark"] .text-slate-500{color:#9aabbd!important;}
  html[data-theme="dark"] .text-slate-400{color:#8396aa!important;}
  html[data-theme="dark"] .text-indigo-700,html[data-theme="dark"] .text-indigo-600{color:#a5b4fc!important;}
  html[data-theme="dark"] .text-emerald-700,html[data-theme="dark"] .text-emerald-600{color:#6ee7b7!important;}
  html[data-theme="dark"] .border-slate-100,html[data-theme="dark"] .border-slate-200,html[data-theme="dark"] .border-slate-300{border-color:#2b3b50!important;}
  html[data-theme="dark"] .border-indigo-100,html[data-theme="dark"] .border-indigo-200{border-color:#34486a!important;}
  html[data-theme="dark"] .border-emerald-100,html[data-theme="dark"] .border-emerald-200{border-color:#245c4b!important;}
  html[data-theme="dark"] .border-amber-200{border-color:#66502b!important;}

  /* Fix middle/highlighted plan card in dark mode */
  html[data-theme="dark"] #plans .bg-emerald-50\/40,
  html[data-theme="dark"] #plans .border-2.border-emerald-600{
    background-color:#14362e!important;
    border-color:#10b981!important;
  }
  html[data-theme="dark"] #plans .border-2.border-emerald-600 h5,
  html[data-theme="dark"] #plans .border-2.border-emerald-600 .text-slate-800{
    color:#f0fdf4!important;
  }
  html[data-theme="dark"] #plans .border-2.border-emerald-600 .text-slate-500,
  html[data-theme="dark"] #plans .border-2.border-emerald-600 .text-slate-400{
    color:#a7f3d0!important;
  }
  html[data-theme="dark"] #plans .border-emerald-600.text-emerald-600{
    color:#6ee7b7!important;
    border-color:#34d399!important;
  }
  html[data-theme="dark"] #plans .border-emerald-600.text-emerald-600:hover{
    background-color:#059669!important;
    color:#ffffff!important;
  }

  html[data-theme="dark"] input,html[data-theme="dark"] select,html[data-theme="dark"] textarea{color:#edf4fb!important;background-color:#172437;}
  html[data-theme="dark"] input::placeholder,html[data-theme="dark"] textarea::placeholder{color:#8396aa!important;}
  html[data-theme="dark"] select option{background:#172437;color:#edf4fb;}
  html[data-theme="dark"] .faq-item{background:#111c2d;border-color:#29384b;}
  html[data-theme="dark"] .faq-item summary{color:#edf4fb;}
  html[data-theme="dark"] .faq-item .faq-answer{color:#b7c5d4;}
  html[data-theme="dark"] .skel{background:linear-gradient(90deg,#1d2b3e 25%,#29394e 50%,#1d2b3e 75%);background-size:200% 100%;}
  html[data-theme="dark"] .modal-card{background:#111c2d!important;border-color:#29384b!important;}
  html[data-theme="dark"] #loginModal .bg-slate-50,html[data-theme="dark"] #applyHelpModal .bg-slate-50{background:#172437!important;}
  html[data-theme="dark"] #loginModal .bg-indigo-50{background:#1b2940!important;}
  html[data-theme="dark"] footer{background:#070d17!important;border-color:#26364a;}
  html[data-theme="dark"] .tile,html[data-theme="dark"] .course-card{box-shadow:0 12px 32px -22px rgba(0,0,0,.9);}
  html[data-theme="dark"] .tile:hover,html[data-theme="dark"] .course-card:hover{border-color:#168866!important;}
  html[data-theme="dark"] .hero-proof span{background:rgba(255,255,255,.07);}
  html[data-theme="dark"] .slide .hero-signup{background:#fff!important;color:#065f46!important;}
  html[data-theme="dark"] .slide .card-in>div{background:#f8fafc!important;color:#172b3a!important;}
  html[data-theme="dark"] .slide .card-in .text-slate-900{color:#172b3a!important;}
  html[data-theme="dark"] .slide .card-in .text-slate-500{color:#64748b!important;}
  html[data-theme="dark"] .slide .card-in .bg-white{background:#fff!important;}
  html[data-theme="dark"] .slide .card-in .bg-slate-100{background:#f1f5f9!important;}
  html[data-theme="dark"] .slide .card-in .border-slate-200{border-color:#e2e8f0!important;}
  html[data-theme="dark"] .slide .card-in .text-slate-700{color:#334155!important;}
  html[data-theme="dark"] .slide .card-in .bg-slate-100 span{color:#475569!important;}

  @media(max-width:767px){
    .slide{min-height:540px;}
    #hero .slide .relative.max-w-7xl{padding-top:42px;padding-bottom:66px;}
    .section-kicker{font-size:11px;}
    .faq-item summary{padding:16px;font-size:14px;}
    .faq-item .faq-answer{padding:0 16px 16px;}
  }
  @media(prefers-reduced-motion:reduce){
    .hero-proof span,.theme-toggle{transition:none;}
  }
.logo-icon {
    width: 40px;
    height: 40px;
    object-fit: contain;
}
.brand-text {
    display: inline-block;
    line-height: 1;
}

.brand-name {
    font-size: 36px;
    font-weight: 800;
    letter-spacing: -1.5px;
    font-family: Arial, sans-serif;
}

.brand-name .job {
    color: #f59e0b;
}

.brand-name .sheba {
    color: #08a982;
}

.brand-tagline {
    font-size: 10px;
    color: #044fc2;
    letter-spacing: 1.2px;
    margin-top: 6px;
    font-family: Arial, sans-serif;
}
.bg-emerald-60{
    --tw-bg-opacity: 1;
    background-color: #fbbf24;
}
@media (max-width: 639px) {
  .logo-icon {
    width: 30px !important;
    height: 30px !important;
  }
  .theme-toggle {
    width: 32px;
    height: 32px;
  }
  .theme-toggle svg {
    width: 15px;
    height: 15px;
  }
  .brand-name {
    font-size: 20px;
    letter-spacing: -0.8px;
  }
  .brand-tagline {
    display: none;
  }
}
  #waFloat {
    position: fixed !important;
    left: 16px !important;
    right: auto !important;
    top: auto !important;
    bottom: calc(env(safe-area-inset-bottom, 0px) + 20px) !important;
    z-index: 2147483647 !important;
    width: 52px !important;
    height: 52px !important;
    flex-shrink: 0 !important;
    border-radius: 9999px !important;
    background-color: #25D366 !important;
    color: #ffffff !important;
    border: 2px solid rgba(255, 255, 255, .9) !important;
    box-shadow: 0 12px 26px -8px rgba(16, 185, 129, .65) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    overflow: visible !important;
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
    transform: translateZ(0) !important;
    transition: transform .25s ease, background-color .25s ease, box-shadow .25s ease;
  }

  #waFloat svg {
    width: 28px !important;
    height: 28px !important;
    display: block !important;
    flex-shrink: 0 !important;
  }

  #waFloat:hover {
    background-color: #1ebe5d !important;
    transform: translateZ(0) translateY(-2px) scale(1.05) !important;
    box-shadow: 0 16px 30px -8px rgba(16, 185, 129, .8) !important;
  }
</style>
</head>

<body>

<!-- ============ SVG icon set ============ -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
<symbol id="i-bell" viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></symbol>
  <symbol id="i-cap" viewBox="0 0 24 24"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/><path d="M22 10v6"/></symbol>
  <symbol id="i-brief" viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></symbol>
  <symbol id="i-file" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h6"/></symbol>
  <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
  <symbol id="i-trophy" viewBox="0 0 24 24"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55-.47.98-.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2z"/></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></symbol>
  <symbol id="i-ext" viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12 5 5L20 7"/></symbol>
  <symbol id="i-checkc" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></symbol>
  <symbol id="i-book" viewBox="0 0 24 24"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></symbol>
  <symbol id="i-bank" viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M3 10h18"/><path d="m5 6 7-3 7 3"/><path d="M4 10v11"/><path d="M20 10v11"/><path d="M8 14v3"/><path d="M12 14v3"/><path d="M16 14v3"/></symbol>
  <symbol id="i-wallet" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01"/><path d="M18 12h.01"/></symbol>
  <symbol id="i-wrench" viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94z"/></symbol>
  <symbol id="i-cart" viewBox="0 0 24 24"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2 2h2l2.7 12.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6L22 7H5"/></symbol>
  <symbol id="i-zap" viewBox="0 0 24 24"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></symbol>
  <symbol id="i-chart" viewBox="0 0 24 24"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></symbol>
  <symbol id="i-laptop" viewBox="0 0 24 24"><path d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9m16 0H4m16 0 1.3 2.5a1 1 0 0 1-.9 1.5H3.6a1 1 0 0 1-.9-1.5L4 16"/></symbol>
  <symbol id="i-star" viewBox="0 0 24 24"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></symbol>
  <symbol id="i-x" viewBox="0 0 24 24"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 7L2 7"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></symbol>
  <symbol id="i-eye" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></symbol>
  <symbol id="i-eye-off" viewBox="0 0 24 24"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="m1 1 22 22"/></symbol>
  <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></symbol>
  <symbol id="i-up" viewBox="0 0 24 24"><path d="m18 15-6-6-6 6"/></symbol>
  <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></symbol>
  <symbol id="i-moon" viewBox="0 0 24 24"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/></symbol>
  <symbol id="i-building" viewBox="0 0 24 24"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/></symbol>
  <symbol id="i-wa" viewBox="0 0 24 24"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></symbol>
  <symbol id="i-fb" viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></symbol>
  <symbol id="i-ig" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></symbol>
  <symbol id="i-in" viewBox="0 0 24 24"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></symbol>
  <symbol id="i-yt" viewBox="0 0 24 24"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/></symbol>
  <symbol id="i-tt" viewBox="0 0 24 24"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/></symbol>
</svg>

<div id="loader"><div class="ring"></div></div>

<!-- ============================================================
     HEADER
     ============================================================ -->
<header id="header" class="bg-white/95 backdrop-blur border-b border-slate-200 sticky z-50 transition-shadow" style="top:env(safe-area-inset-top,0px)">
  <div class="max-w-7xl mx-auto px-3 sm:px-4 py-2.5 sm:py-3 flex items-center justify-between gap-2 sm:gap-3">
    <a href="index.php" class="flex items-center gap-2 sm:gap-3 min-w-0" aria-label="Online Exam System home">
      <div class="bg-emerald-60 text-white p-1.5 sm:p-2 rounded-2xl shadow-md flex-none">
        <img src="img/jobsheba_icon.png" class="object-contain logo-icon" alt="JobSheba">
      </div>
      <div class="min-w-0">
        <div class="brand-text">
          <div class="brand-name">
            <span class="job">Job</span><span class="sheba">Sheba</span>
          </div>
          <div class="brand-tagline hidden xs:block sm:block">
            JOB PORTAL & CAREER PREPARATION
          </div>
        </div>
      </div>
    </a>

    <nav class="hidden lg:flex items-center gap-1" aria-label="Main navigation">
      <a href="#courses" class="navlink px-3 py-2 text-sm font-semibold text-slate-700">পরীক্ষাসমূহ</a>
      <a href="#live-circulars" class="navlink px-3 py-2 text-sm font-semibold text-slate-700">Job Circulars</a>
      <a href="#services" class="navlink px-3 py-2 text-sm font-semibold text-slate-700">সুবিধাসমূহ</a>
      <a href="#plans" class="navlink px-3 py-2 text-sm font-semibold text-slate-700">Pricing</a>
      <a href="#faq" class="navlink px-3 py-2 text-sm font-semibold text-slate-700">FAQ</a>
      <a href="leaderboard.php" class="navlink px-3 py-2 text-sm font-semibold text-slate-700 flex items-center gap-1.5"><svg class="ic w-4 h-4 text-amber-500"><use href="#i-trophy"/></svg> Leaderboard</a>
      <a href="articles.php" class="navlink px-3 py-2 text-sm font-semibold text-slate-700 flex items-center gap-1.5"><svg class="ic w-4 h-4 text-emerald-600"><use href="#i-book"/></svg> Articles</a>
    </nav>

    <div class="flex items-center gap-1.5 sm:gap-2 flex-none">
      <button type="button" class="theme-toggle" data-theme-toggle aria-label="Switch to dark mode" title="Dark mode"><svg class="ic" data-theme-icon><use href="#i-moon"/></svg></button>
      <button type="button" data-open-login class="inline-flex items-center gap-1 px-2.5 sm:px-4 py-1.5 sm:py-2 text-[11px] sm:text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-full transition whitespace-nowrap"><svg class="ic w-3.5 h-3.5 sm:w-4 sm:h-4 hidden sm:inline"><use href="#i-user"/></svg> Login</button>
      <a href="register.php" class="join-btn shine inline-flex items-center gap-1 rounded-full px-3 sm:px-5 py-1.5 sm:py-2.5 text-[11px] sm:text-sm font-bold text-white transition whitespace-nowrap"><span class="sm:hidden">Signup</span><span class="hidden sm:inline">Free Signup</span> <svg class="ic w-3.5 h-3.5 sm:w-4 sm:h-4 hidden sm:inline"><use href="#i-arrow"/></svg></a>
      <button type="button" id="burger" class="burger lg:hidden flex flex-col gap-[5px] p-1.5 sm:p-2 ml-0.5" aria-label="মেনু খুলুন" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
  </div>

  <div id="mnav" class="lg:hidden bg-white border-t border-slate-100">
    <div class="px-4 py-3 flex flex-col">
      <a href="#courses" class="py-2.5 text-sm font-semibold text-slate-700 border-b border-slate-100">পরীক্ষাসমূহ</a>
      <a href="#live-circulars" class="py-2.5 text-sm font-semibold text-slate-700 border-b border-slate-100">Job Circulars & A-Z Support</a>
      <a href="#services" class="py-2.5 text-sm font-semibold text-slate-700 border-b border-slate-100">সুবিধাসমূহ</a>
      <a href="#plans" class="py-2.5 text-sm font-semibold text-slate-700 border-b border-slate-100">Pricing & Plans</a>
      <a href="#faq" class="py-2.5 text-sm font-semibold text-slate-700 border-b border-slate-100">FAQ</a>
      <a href="leaderboard.php" class="py-2.5 text-sm font-semibold text-slate-700 border-b border-slate-100">Leaderboard</a>
      <a href="articles.php" class="py-2.5 text-sm font-semibold text-slate-700">Articles</a>
    </div>
  </div>
  <div id="progress"></div>
</header>

<main>

<!-- ============================================================
     HERO CAROUSEL
     ============================================================ -->
<section id="hero" class="relative overflow-hidden">
  <div id="slides" class="slides"></div>

  <button type="button" id="prev" class="hidden md:flex absolute left-4 top-1/2 -translate-y-1/2 z-10 w-11 h-11 rounded-full bg-white/15 hover:bg-white/30 text-white items-center justify-center backdrop-blur transition" aria-label="আগের স্লাইড">
    <svg class="ic w-5 h-5 rotate-180"><use href="#i-arrow"/></svg>
  </button>
  <button type="button" id="next" class="hidden md:flex absolute right-4 top-1/2 -translate-y-1/2 z-10 w-11 h-11 rounded-full bg-white/15 hover:bg-white/30 text-white items-center justify-center backdrop-blur transition" aria-label="পরের স্লাইড">
    <svg class="ic w-5 h-5"><use href="#i-arrow"/></svg>
  </button>
  <div id="dots" class="absolute bottom-5 left-1/2 -translate-x-1/2 z-10 flex items-center gap-2"></div>
</section>

<!-- Ticker -->
<div class="bg-slate-950 text-emerald-50 overflow-hidden py-2.5 text-sm">
  <div class="marquee" id="marquee"></div>
</div>

<!-- ============================================================
     NEW: LIVE CIRCULARS & HIGHLIGHTED A-TO-Z APPLICATION SERVICE
     ============================================================ -->
<section id="live-circulars" class="py-14 sm:py-20 bg-white border-b border-slate-200">
  <div class="max-w-7xl mx-auto px-4 space-y-10">

    <!-- Section Header -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 reveal">
      <div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full mb-2">
          <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span> লাইভ নিয়োগ বিজ্ঞপ্তি ও আবেদন সেবা
        </span>
        <h2 class="text-2xl sm:text-4xl font-bold text-slate-900 tracking-tight">চলমান জব সার্কুলার ও A-Z আবেদন সাপোর্ট</h2>
        <p class="text-slate-600 text-sm mt-1.5 max-w-2xl">নিজে আবেদন করতে না পারলে নিশ্চিন্ত থাকুন—বন্ধুর মতো পাশে থেকে নির্ভুলভাবে আমরা আপনার সম্পূর্ণ আবেদন সম্পন্ন করে দেব।</p>
      </div>
      <a href="circulars.php" class="shine inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-sm border border-indigo-200 transition self-start md:self-auto">
        <span>সকল সার্কুলার দেখুন</span>
        <svg class="ic w-4 h-4"><use href="#i-arrow"/></svg>
      </a>
    </div>

    <!-- Highlighted A-to-Z Application Service Banner -->
    <div class="reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-teal-900 to-slate-900 text-white p-6 sm:p-8 lg:p-10 shadow-xl border border-emerald-700/40">
      <div class="absolute inset-0 dots opacity-10"></div>
      <div class="blob w-52 h-52 bg-emerald-400/15 -top-16 -right-12"></div>

      <div class="relative grid lg:grid-cols-12 gap-8 items-center">
        <!-- Left Info -->
        <div class="lg:col-span-7 space-y-4">
          <div class="inline-flex items-center gap-2 bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 px-3.5 py-1 rounded-full text-xs font-bold">
            <svg class="ic w-4 h-4 text-emerald-400"><use href="#i-wa"/></svg> স্পেশাল সার্ভিস: A-Z অনলাইন আবেদন সহায়তা
          </div>
          <h3 class="text-2xl sm:text-3xl font-bold leading-snug">ফর্ম পূরণে ভুল হওয়ার ভয়? আমরাই করে দিচ্ছি আপনার A-to-Z আবেদন!</h3>
          <p class="text-emerald-100/90 text-sm leading-relaxed">
            ছবি ও স্বাক্ষর রিসাইজ, সঠিক কোটা ও তথ্য পূরণ থেকে শুরু করে পেমেন্ট এবং ফাইনাল <b>Applicant Copy</b> সংগ্রহ—সব দায়িত্ব আমাদের। আগে <b>Draft Copy</b> দেখে নিশ্চিত হয়ে তারপর পেমেন্ট করুন।
          </p>

          <!-- 3 Mini Steps -->
          <div class="grid sm:grid-cols-3 gap-3 pt-2">
            <div class="bg-white/10 backdrop-blur-xs border border-white/15 rounded-xl p-3">
              <span class="text-xs font-bold text-amber-300 block">ধাপ ১: তথ্য প্রেরণ</span>
              <p class="text-xs text-slate-200 mt-1">WhatsApp-এ ছবি, স্বাক্ষর ও শিক্ষাগত তথ্য পাঠান।</p>
            </div>
            <div class="bg-white/10 backdrop-blur-xs border border-white/15 rounded-xl p-3">
              <span class="text-xs font-bold text-amber-300 block">ধাপ ২: Draft যাচাই</span>
              <p class="text-xs text-slate-200 mt-1">ফাইনাল সাবমিটের আগে ফর্মের প্রিভিউ দেখে নিশ্চিত হোন।</p>
            </div>
            <div class="bg-white/10 backdrop-blur-xs border border-white/15 rounded-xl p-3">
              <span class="text-xs font-bold text-amber-300 block">ধাপ ৩: পেমেন্ট ও কপি</span>
              <p class="text-xs text-slate-200 mt-1">bKash/Nagad-এ ফি পাঠালেই পাবেন চূড়ান্ত কপি।</p>
            </div>
          </div>
        </div>

        <!-- Right CTA Box -->
        <div class="lg:col-span-5">
          <div class="bg-white text-slate-800 rounded-2xl p-6 shadow-2xl border border-emerald-100 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <div>
                <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">সরাসরি হেল্পডেস্ক</span>
                <h4 class="text-lg font-bold text-slate-900">WhatsApp আবেদন সাপোর্ট</h4>
              </div>
              <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                <svg class="ic w-6 h-6"><use href="#i-wa"/></svg>
              </div>
            </div>

            <ul class="space-y-2 text-xs text-slate-600">
              <li class="flex items-center gap-2"><svg class="ic w-4 h-4 text-emerald-600"><use href="#i-checkc"/></svg> ১০০% নির্ভুল তথ্য এন্ট্রি ও ফটো রিসাইজ</li>
              <li class="flex items-center gap-2"><svg class="ic w-4 h-4 text-emerald-600"><use href="#i-checkc"/></svg> পেমেন্টের পূর্বে Draft Copy চেক করার সুবিধা</li>
              <li class="flex items-center gap-2"><svg class="ic w-4 h-4 text-emerald-600"><use href="#i-checkc"/></svg> সহজ পেমেন্ট: <b>bKash / Nagad</b> (সরকারি ফি + সামান্য চার্জ)</li>
            </ul>

            <a href="https://wa.me/<?php echo $whatsapp_no; ?>?text=<?php echo urlencode('আসসালামু আলাইকুম, আমি সরকারি চাকরির অনলাইন আবেদনের জন্য আপনাদের A-Z সাপোর্ট নিতে চাই।'); ?>" 
               target="_blank" rel="noopener noreferrer"
               class="wa-pulse shine w-full py-3.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-lg transition">
              <svg class="ic w-5 h-5"><use href="#i-wa"/></svg>
              <span>WhatsApp-এ কথা বলুন (+880 1954-819285)</span>
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Latest 3 Circulars Grid from Database -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 reveal" style="--d:120ms">
      <?php 
        if ($homeCirculars && $homeCirculars->num_rows > 0) {
            $count = 0;
            while ($row = $homeCirculars->fetch_assoc()) {
                if ($count >= 3) break;
                $count++;
                $formatted_deadline = date("d M, Y", strtotime($row['deadline']));
                $safe_title = htmlspecialchars((string)$row['title'], ENT_QUOTES, 'UTF-8');
                $safe_category = htmlspecialchars((string)($row['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');
                $safe_organization = htmlspecialchars((string)($row['organization'] ?? ''), ENT_QUOTES, 'UTF-8');
                $safe_vacancy = htmlspecialchars((string)($row['vacancy'] ?? ''), ENT_QUOTES, 'UTF-8');
                $pdf_url_value = trim((string)($row['pdf_url'] ?? ''));
                $apply_url_value = trim((string)($row['apply_url'] ?? ''));
                $is_safe_url = static function ($url) {
                    return $url !== '' && (preg_match('~^(https?://|/|\./|\.\./)~i', $url) === 1);
                };
                $safe_pdf_url = $is_safe_url($pdf_url_value) ? htmlspecialchars($pdf_url_value, ENT_QUOTES, 'UTF-8') : '#';
                $safe_apply_url = $is_safe_url($apply_url_value) ? htmlspecialchars($apply_url_value, ENT_QUOTES, 'UTF-8') : '#';
      ?>
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-2.5 py-1 text-[11px] font-bold text-indigo-700 bg-indigo-50 border border-indigo-100 rounded-lg">
                        <?php echo $safe_category; ?>
                    </span>
                    <span class="text-[11px] font-semibold text-rose-600 flex items-center gap-1 bg-rose-50 px-2 py-0.5 rounded-md border border-rose-100">
                        <svg class="ic w-3.5 h-3.5"><use href="#i-clock"/></svg> শেষ: <?php echo $formatted_deadline; ?>
                    </span>
                </div>

                <div>
                    <h3 class="text-base font-bold text-slate-800 line-clamp-2 hover:text-indigo-600 transition">
                        <?php echo $safe_title; ?>
                    </h3>
                    <p class="text-xs text-slate-500 mt-1 font-medium flex items-center gap-1.5">
                        <svg class="ic w-3.5 h-3.5 text-slate-400"><use href="#i-building"/></svg>
                        <span><?php echo $safe_organization; ?></span>
                    </p>
                </div>

                <div class="bg-slate-50 border border-slate-100 rounded-xl p-3 flex items-center justify-between text-xs">
                    <div>
                        <span class="block text-[10px] text-slate-400 font-bold uppercase">মোট পদসংখ্যা</span>
                        <span class="font-bold text-slate-700"><?php echo $safe_vacancy !== '' ? $safe_vacancy : 'বিজ্ঞপ্তি দেখুন'; ?></span>
                    </div>
                    <div class="text-right">
                        <span class="block text-[10px] text-slate-400 font-bold uppercase">আবেদনের মাধ্যম</span>
                        <span class="font-bold text-slate-700">অনলাইন পোর্টালে</span>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <?php if (!empty($row['pdf_url'])): ?>
                        <a href="<?php echo $safe_pdf_url; ?>" target="_blank" rel="noopener noreferrer" class="px-3 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition flex items-center gap-1.5">
                            <svg class="ic w-3.5 h-3.5 text-rose-500"><use href="#i-file"/></svg>
                            <span>PDF নোটিশ</span>
                        </a>
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>

                    <a href="<?php echo $safe_apply_url; ?>" target="_blank" rel="noopener noreferrer" class="px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-md shadow-indigo-600/20 transition flex items-center gap-1.5">
                        <span>আবেদন করুন</span>
                        <svg class="ic w-3.5 h-3.5"><use href="#i-ext"/></svg>
                    </a>
                </div>

                <button type="button" 
                        data-circular-title="<?php echo $safe_title; ?>"
                        class="w-full py-2.5 px-3 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl transition flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="ic w-4 h-4 text-emerald-600"><use href="#i-wa"/></svg>
                    <span>আবেদন সহায়তা নিন (A-Z সাপোর্ট)</span>
                </button>
            </div>
        </div>
      <?php 
            }
        } else {
      ?>
        <div class="col-span-full bg-slate-50 border border-slate-200 rounded-2xl p-8 text-center">
            <p class="text-sm font-bold text-slate-700">বর্তমানে কোনো নতুন সার্কুলার নেই, তবে যেকোনো চলমান নিয়োগে আবেদনের জন্য আমাদের WhatsApp-এ নক করতে পারেন।</p>
        </div>
      <?php } ?>
    </div>

  </div>
</section>

<!-- ============================================================
     COURSES
     ============================================================ -->
<section id="courses" class="py-14 sm:py-20">
  <div class="max-w-7xl mx-auto px-4">
    <div class="text-center mb-8 reveal">
      <h2 class="text-2xl sm:text-4xl font-bold text-slate-900 tracking-tight">আপনার Target Exam বেছে নিন</h2>
      <div class="uline"></div>
      <p class="text-slate-600 text-sm mt-4 max-w-xl mx-auto">পছন্দের Exam Category খুঁজে নিন, Subscription Duration নির্বাচন করুন এবং প্রস্তুতি শুরু করুন।</p>
    </div>

    <div class="grid md:grid-cols-3 gap-3 mb-8 reveal" style="--d:100ms">
      <select id="fGroup" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-medium shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="all">সব ধরনের পরীক্ষা</option>
        <option value="govt">সরকারি চাকরি</option>
        <option value="teacher">শিক্ষক নিয়োগ</option>
        <option value="bank">ব্যাংক</option>
        <option value="eng">ইঞ্জিনিয়ারিং</option>
      </select>
      <select id="fDur" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-medium shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="3_months">ট্রায়াল প্যাক – ৩ মাস</option>
        <option value="6_months" selected>স্ট্যান্ডার্ড – ৬ মাস</option>
        <option value="1_year">প্রিমিয়াম – ১ বছর</option>
      </select>
      <div class="flex items-center rounded-xl border border-slate-300 bg-white shadow-sm focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500">
        <span class="px-3.5 text-slate-400"><svg class="ic w-4 h-4"><use href="#i-search"/></svg></span>
        <input id="fSearch" type="text" placeholder="পরীক্ষার নাম খুঁজুন" class="w-full py-3 pr-4 bg-transparent text-sm focus:outline-none">
      </div>
    </div>

    <div id="grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6"></div>

    <div id="notFound" class="hidden text-center py-12">
      <p class="text-lg font-bold text-rose-600">কোনো পরীক্ষা পাওয়া যায়নি</p>
      <p class="text-sm text-slate-500 mt-1">ফিল্টার বদলে বা অন্য নাম লিখে আবার চেষ্টা করুন।</p>
    </div>
  </div>
</section>

<!-- ============================================================
     COUNTERS
     ============================================================ -->
<section class="bg-gradient-to-br from-slate-900 to-emerald-950 text-white relative overflow-hidden">
  <div class="absolute inset-0 dots opacity-10"></div>
  <div class="relative max-w-7xl mx-auto px-4 py-12 grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
    <div class="reveal"><div class="text-4xl sm:text-5xl font-black" data-count="5">০</div><p class="text-indigo-200 text-sm mt-1">পরীক্ষার ক্যাটাগরি</p></div>
    <div class="reveal" style="--d:100ms"><div class="text-4xl sm:text-5xl font-black" data-count="3">০</div><p class="text-indigo-200 text-sm mt-1">Subscription Plans</p></div>
    <div class="reveal" style="--d:200ms"><div class="text-4xl sm:text-5xl font-black" data-count="125" data-pre="৳ ">০</div><p class="text-indigo-200 text-sm mt-1">প্রতি মাসে খরচ শুরু</p></div>
    <div class="reveal" style="--d:300ms"><div class="text-4xl sm:text-5xl font-black" data-count="12" data-suf=" মাস">০</div><p class="text-indigo-200 text-sm mt-1">সর্বোচ্চ মেয়াদ</p></div>
  </div>
</section>

<!-- ============================================================
     SERVICES
     ============================================================ -->
<section id="services" class="py-14 sm:py-20">
  <div class="max-w-7xl mx-auto px-4">
    <div class="text-center mb-10 reveal">
      <h2 class="text-2xl sm:text-4xl font-bold text-slate-900 tracking-tight">এক Platform-এ Preparation-এর সব Tools</h2>
      <div class="uline"></div>
    </div>
    <div id="tiles" class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6"></div>
  </div>
</section>

<!-- ============================================================
     FEATURE BLOCK 1
     ============================================================ -->
<section class="pb-14 sm:pb-20">
  <div class="max-w-6xl mx-auto px-4 grid md:grid-cols-2 gap-10 items-center">
    <div class="reveal reveal-l order-2 md:order-1">
      <h3 class="text-sm font-semibold text-indigo-600 mb-1">যেকোনো জায়গা থেকে</h3>
      <h2 class="text-2xl sm:text-4xl font-bold text-slate-900 tracking-tight leading-tight mb-4">যেকোনো Device থেকে নিজের সুবিধামতো Exam দিন</h2>
      <p class="text-slate-600 leading-relaxed">মোবাইল, ট্যাবলেট বা কম্পিউটার — ব্রাউজার খুলে লগইন করলেই পরীক্ষা দেওয়া যায়। পেমেন্ট সম্পন্ন হওয়ার সাথে সাথেই সকল মডেল টেস্ট একটিভ হয়ে যায়, অপেক্ষা করতে হয় না।</p>
      <ul class="mt-5 space-y-2.5 text-sm text-slate-700">
        <li class="flex items-center gap-2"><svg class="ic w-5 h-5 text-emerald-600"><use href="#i-checkc"/></svg> পেমেন্টের পরেই সব পরীক্ষা চালু</li>
        <li class="flex items-center gap-2"><svg class="ic w-5 h-5 text-emerald-600"><use href="#i-checkc"/></svg> বিষয়ভিত্তিক ও পূর্ণাঙ্গ দুই ধরনের পরীক্ষা</li>
        <li class="flex items-center gap-2"><svg class="ic w-5 h-5 text-emerald-600"><use href="#i-checkc"/></svg> ফলাফল দেখা যায় Exam Records-এ</li>
      </ul>
      <a href="register.php" class="shine mt-7 inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-6 py-3 shadow-lg transition">ফ্রি সাইনআপ করুন <svg class="ic w-4 h-4"><use href="#i-arrow"/></svg></a>
    </div>

    <div class="reveal reveal-r order-1 md:order-2">
      <div class="relative">
        <div class="absolute -inset-4 bg-gradient-to-br from-indigo-10 to-amber-100 rounded-3xl -rotate-2"></div>
        <div class="relative bg-white rounded-2xl border border-slate-200 shadow-xl p-6">
          <div class="flex items-center justify-between mb-5">
            <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-rose-400"></span><span class="w-3 h-3 rounded-full bg-amber-400"></span><span class="w-3 h-3 rounded-full bg-emerald-400"></span></div>
            <span class="text-xs text-slate-400">ফলাফল (নমুনা)</span>
          </div>
          <div class="flex items-center gap-6">
            <div class="relative w-32 h-32 flex-none" style="--p:.82">
              <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                <circle cx="50" cy="50" r="45" fill="none" stroke="#e0e7ff" stroke-width="9"/>
                <circle class="ringp" cx="50" cy="50" r="45" fill="none" stroke="#4f46e5" stroke-width="9" stroke-linecap="round"/>
              </svg>
              <div class="absolute inset-0 flex flex-col items-center justify-center"><span class="text-2xl font-black text-slate-900">৮২%</span><span class="text-[11px] text-slate-500">সঠিক উত্তর</span></div>
            </div>
            <div class="flex-1 space-y-3">
              <div><div class="flex justify-between text-xs text-slate-500 mb-1"><span>বাংলা</span><span>৯০%</span></div><div class="h-2 rounded-full bg-slate-100"><div class="bar h-2 rounded-full bg-indigo-500" style="--w:90%"></div></div></div>
              <div><div class="flex justify-between text-xs text-slate-500 mb-1"><span>গণিত</span><span>৭৫%</span></div><div class="h-2 rounded-full bg-slate-100"><div class="bar h-2 rounded-full bg-emerald-500" style="--w:75%"></div></div></div>
              <div><div class="flex justify-between text-xs text-slate-500 mb-1"><span>সাধারণ জ্ঞান</span><span>৮০%</span></div><div class="h-2 rounded-full bg-slate-100"><div class="bar h-2 rounded-full bg-amber-500" style="--w:80%"></div></div></div>
            </div>
          </div>
          <div class="mt-5 space-y-2"><div class="skel h-3 rounded w-11/12"></div><div class="skel h-3 rounded w-8/12"></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     FEATURE BLOCK 2
     ============================================================ -->
<section class="pb-14 sm:pb-20">
  <div class="max-w-6xl mx-auto px-4 grid md:grid-cols-2 gap-10 items-center">
    <div class="reveal reveal-l">
      <div class="bg-white rounded-2xl border border-slate-200 shadow-xl p-6">
        <div class="flex items-center justify-between mb-4">
          <h4 class="font-bold text-slate-900 flex items-center gap-2"><svg class="ic w-5 h-5 text-amber-500"><use href="#i-trophy"/></svg> Leaderboard</h4>
          <span class="text-xs bg-slate-100 text-slate-500 rounded-full px-3 py-1">নমুনা তালিকা</span>
        </div>
        <ul class="space-y-3">
          <li class="flex items-center gap-3"><span class="w-8 h-8 rounded-full bg-amber-100 text-amber-600 font-bold text-sm flex items-center justify-center">১</span><span class="w-28 text-sm font-medium text-slate-700">পরীক্ষার্থী ক</span><div class="flex-1 h-2.5 rounded-full bg-slate-100"><div class="bar h-2.5 rounded-full bg-amber-500" style="--w:96%"></div></div><span class="text-xs text-slate-500 w-9 text-right">৯৬</span></li>
          <li class="flex items-center gap-3"><span class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 font-bold text-sm flex items-center justify-center">২</span><span class="w-28 text-sm font-medium text-slate-700">পরীক্ষার্থী খ</span><div class="flex-1 h-2.5 rounded-full bg-slate-100"><div class="bar h-2.5 rounded-full bg-indigo-500" style="--w:91%"></div></div><span class="text-xs text-slate-500 w-9 text-right">৯১</span></li>
          <li class="flex items-center gap-3"><span class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 font-bold text-sm flex items-center justify-center">৩</span><span class="w-28 text-sm font-medium text-slate-700">পরীক্ষার্থী গ</span><div class="flex-1 h-2.5 rounded-full bg-slate-100"><div class="bar h-2.5 rounded-full bg-indigo-500" style="--w:87%"></div></div><span class="text-xs text-slate-500 w-9 text-right">৮৭</span></li>
          <li class="flex items-center gap-3"><span class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 font-bold text-sm flex items-center justify-center">৪</span><span class="w-28 text-sm font-medium text-slate-700">পরীক্ষার্থী ঘ</span><div class="flex-1 h-2.5 rounded-full bg-slate-100"><div class="bar h-2.5 rounded-full bg-indigo-400" style="--w:80%"></div></div><span class="text-xs text-slate-500 w-9 text-right">৮০</span></li>
        </ul>
      </div>
    </div>
    <div class="reveal reveal-r">
      <h3 class="text-sm font-semibold text-indigo-600 mb-1">নিজেকে যাচাই করুন</h3>
      <h2 class="text-2xl sm:text-4xl font-bold text-slate-900 tracking-tight leading-tight mb-4">Leaderboard-এ নিজের অবস্থান দেখুন</h2>
      <p class="text-slate-600 leading-relaxed">পরীক্ষা দিন, ফলাফল দেখুন, তারপর লিডারবোর্ডে অন্য পরীক্ষার্থীদের সাথে নিজের অবস্থান মিলিয়ে নিন। প্রতিটি পরীক্ষার রেকর্ড Exam Records-এ জমা থাকে, তাই আগের ফলের সাথে তুলনা করাও সহজ।</p>
      <div class="mt-7 flex flex-wrap gap-3">
        <a href="leaderboard.php" class="shine inline-flex items-center gap-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold px-6 py-3 shadow-lg transition"><svg class="ic w-4 h-4"><use href="#i-trophy"/></svg> Leaderboard দেখুন</a>
        <a href="exam_history.php" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold px-6 py-3 transition"><svg class="ic w-4 h-4"><use href="#i-clock"/></svg> Exam Records</a>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     PLANS
     ============================================================ -->
<section id="plans" class="py-14 sm:py-20 bg-white border-y border-slate-200">
  <div class="max-w-5xl mx-auto px-4">
    <div class="text-center mb-10 reveal">
      <h2 class="text-2xl sm:text-4xl font-bold text-slate-900 tracking-tight">Subscription Plans</h2>
      <div class="uline"></div>
      <p class="text-slate-600 text-sm mt-4 max-w-xl mx-auto">মেয়াদ যত বেশি, মাসিক খরচ তত কম। সব দামে ট্যাক্স যুক্ত আছে।</p>
    </div>
    <div class="grid md:grid-cols-3 gap-6">
      <div class="reveal" style="--d:0ms">
        <div class="h-full p-6 bg-white border border-slate-200 rounded-2xl text-center hover:-translate-y-2 hover:shadow-xl transition-all duration-300 flex flex-col">
          <span class="text-xs font-semibold text-slate-500">ট্রায়াল প্যাক</span>
          <h5 class="text-2xl font-bold text-slate-800 mt-1">৩ মাস</h5>
          <p class="text-4xl font-black text-emerald-600 my-3">৳ ৫০০</p>
          <span class="text-xs text-slate-400">প্রতি মাসে ৳ ১৬৬</span>
          <a href="subscription.php" class="mt-6 rounded-xl border-2 border-emerald-600 text-emerald-600 hover:bg-emerald-600 hover:text-white font-bold py-2.5 transition">প্ল্যান নিন</a>
        </div>
      </div>
      <div class="reveal" style="--d:120ms">
        <div class="relative h-full p-6 bg-emerald-50/40 border-2 border-emerald-600 rounded-2xl text-center shadow-xl md:-translate-y-3 hover:-translate-y-5 transition-all duration-300 flex flex-col overflow-hidden">
          <span class="absolute top-0 right-0 bg-emerald-600 text-white text-[11px] font-bold px-3 py-1 rounded-bl-xl">পপুলার</span>
          <span class="text-xs font-semibold text-slate-500">স্ট্যান্ডার্ড</span>
          <h5 class="text-2xl font-bold text-slate-800 mt-1">৬ মাস</h5>
          <p class="text-4xl font-black text-emerald-600 my-3">৳ ৯০০</p>
          <span class="text-xs text-slate-400">প্রতি মাসে ৳ ১৫০</span>
          <a href="subscription.php" class="shine mt-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 shadow-lg transition">প্ল্যান নিন</a>
        </div>
      </div>
      <div class="reveal" style="--d:240ms">
        <div class="relative h-full p-6 bg-white border border-slate-200 rounded-2xl text-center hover:-translate-y-2 hover:shadow-xl transition-all duration-300 flex flex-col overflow-hidden">
          <span class="absolute top-0 right-0 bg-amber-500 text-white text-[11px] font-bold px-3 py-1 rounded-bl-xl">সেরা ছাড়</span>
          <span class="text-xs font-semibold text-slate-500">প্রিমিয়াম প্যাক</span>
          <h5 class="text-2xl font-bold text-slate-800 mt-1">১ বছর (১২ মাস)</h5>
          <p class="text-4xl font-black text-emerald-600 my-3">৳ ১,৫০০</p>
          <span class="text-xs text-slate-400">প্রতি মাসে ৳ ১২৫</span>
          <a href="subscription.php" class="mt-6 rounded-xl border-2 border-emerald-600 text-emerald-600 hover:bg-emerald-600 hover:text-white font-bold py-2.5 transition">প্ল্যান নিন</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     STEPS
     ============================================================ -->
<section class="py-14 sm:py-20">
  <div class="max-w-6xl mx-auto px-4">
    <div class="text-center mb-12 reveal">
      <h2 class="text-2xl sm:text-4xl font-bold text-slate-900 tracking-tight">মাত্র ৪ ধাপে শুরু করুন</h2>
      <div class="uline"></div>
    </div>
    <div class="relative reveal">
      <div class="hidden md:block absolute top-8 left-[12.5%] right-[12.5%] h-1 bg-slate-200 rounded-full overflow-hidden"><div class="stepline h-full bg-gradient-to-r from-indigo-600 to-amber-500"></div></div>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-8 relative">
        <div class="text-center"><div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-600 text-white flex items-center justify-center shadow-lg"><svg class="ic w-7 h-7"><use href="#i-user"/></svg></div><p class="mt-4 text-xs font-bold text-emerald-600">ধাপ ১</p><h4 class="font-bold text-slate-800">ফ্রি সাইনআপ</h4><p class="text-xs text-slate-500 mt-1">নাম ও ইমেইল দিয়ে একাউন্ট খুলুন</p></div>
        <div class="text-center"><div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-600 text-white flex items-center justify-center shadow-lg"><svg class="ic w-7 h-7"><use href="#i-book"/></svg></div><p class="mt-4 text-xs font-bold text-emerald-600">ধাপ ২</p><h4 class="font-bold text-slate-800">পরীক্ষা ও মেয়াদ বাছুন</h4><p class="text-xs text-slate-500 mt-1">৩ মাস, ৬ মাস বা ১ বছর</p></div>
        <div class="text-center"><div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-600 text-white flex items-center justify-center shadow-lg"><svg class="ic w-7 h-7"><use href="#i-cart"/></svg></div><p class="mt-4 text-xs font-bold text-emerald-600">ধাপ ৩</p><h4 class="font-bold text-slate-800">পেমেন্ট করুন</h4><p class="text-xs text-slate-500 mt-1">পেমেন্টের সাথে সাথে একটিভ</p></div>
        <div class="text-center"><div class="w-16 h-16 mx-auto rounded-2xl bg-amber-500 text-white flex items-center justify-center shadow-lg"><svg class="ic w-7 h-7"><use href="#i-file"/></svg></div><p class="mt-4 text-xs font-bold text-amber-600">ধাপ ৪</p><h4 class="font-bold text-slate-800">পরীক্ষা দিন</h4><p class="text-xs text-slate-500 mt-1">ফলাফল ও লিডারবোর্ড দেখুন</p></div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     FAQ
     ============================================================ -->
<section id="faq" class="py-14 sm:py-20 bg-slate-50 border-y border-slate-200">
  <div class="max-w-4xl mx-auto px-4">
    <div class="text-center mb-9 reveal">
      <span class="section-kicker">সহজ উত্তর, সহজ শুরু</span>
      <h2 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-3">Frequently Asked Questions</h2>
      <p class="text-slate-600 text-sm mt-3">Exam, subscription ও account নিয়ে সাধারণ কিছু প্রশ্নের উত্তর।</p>
      <div class="uline"></div>
    </div>
    <div class="space-y-3 reveal" style="--d:100ms">
      <details class="faq-item" open>
        <summary>কীভাবে Free Account তৈরি করব?</summary>
        <div class="faq-answer">Header-এর <b>Free Signup</b> বাটনে ক্লিক করে Registration সম্পন্ন করুন। Account তৈরি করার পর আপনার প্রয়োজন অনুযায়ী Exam Category ও Subscription Plan বেছে নিতে পারবেন।</div>
      </details>
      <details class="faq-item">
        <summary>কোন কোন পরীক্ষার জন্য প্রস্তুতি নিতে পারব?</summary>
        <div class="faq-answer">এই Homepage-এ BCS Preliminary, NTRCA, Primary Assistant Teacher, Bank Jobs এবং Sub Assistant Engineer-এর প্রস্তুতির ক্যাটাগরি রয়েছে।</div>
      </details>
      <details class="faq-item">
        <summary>কী কী Subscription Duration পাওয়া যায়?</summary>
        <div class="faq-answer">বর্তমান প্ল্যানে ৩ মাস, ৬ মাস এবং ১ বছরের option রয়েছে। নির্দিষ্ট Exam Category নির্বাচন করলে প্রযোজ্য মূল্য দেখতে পারবেন।</div>
      </details>
      <details class="faq-item">
        <summary>Payment করার পর কখন পরীক্ষা দিতে পারব?</summary>
        <div class="faq-answer">বর্তমান সিস্টেম অনুযায়ী payment সম্পন্ন হলে নির্বাচিত পরীক্ষার access activate হওয়ার কথা। কোনো সমস্যা হলে Support-এর সঙ্গে যোগাযোগ করুন।</div>
      </details>
      <details class="faq-item">
        <summary>আগের পরীক্ষার Result কোথায় পাব?</summary>
        <div class="faq-answer"><b>Exam Records</b> থেকে আগের পরীক্ষার ফলাফল দেখা যাবে। Leaderboard থেকে অন্য পরীক্ষার্থীদের সঙ্গে নিজের অবস্থানও মিলিয়ে নিতে পারবেন।</div>
      </details>
      <details class="faq-item">
        <summary>সরকারি চাকরির Online Application-এ কি সাহায্য পাওয়া যাবে?</summary>
        <div class="faq-answer">হ্যাঁ। Circular-এর পাশে থাকা <b>A-Z Application Support</b> option ব্যবহার করে WhatsApp-এ যোগাযোগ করতে পারবেন।</div>
      </details>
    </div>
  </div>
</section>

<!-- ============================================================
     FINAL CTA
     ============================================================ -->
<section class="px-4 pb-16">
  <div class="reveal max-w-5xl mx-auto relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 to-emerald-950 text-white px-6 py-12 sm:px-12 text-center shadow-2xl">
    <div class="absolute inset-0 dots opacity-10"></div>
    <div class="blob w-40 h-40 bg-white/10 -top-10 -left-10"></div>
    <div class="blob w-56 h-56 bg-amber-400/20 -bottom-20 -right-16" style="animation-delay:-3s"></div>
    <div class="relative">
      <h2 class="text-2xl sm:text-4xl font-bold tracking-tight">আজই আপনার Preparation Journey শুরু করুন</h2>
      <p class="text-indigo-200 mt-3 max-w-xl mx-auto text-sm sm:text-base">একাউন্ট খুলতে কোনো খরচ নেই। পরীক্ষা ও মেয়াদ বেছে নিয়ে যখন ইচ্ছা সাবস্ক্রাইব করুন।</p>
      <div class="mt-8 flex flex-wrap justify-center gap-3">
        <a href="register.php" class="shine inline-flex items-center gap-2 rounded-full bg-white text-indigo-700 font-bold px-7 py-3 shadow-lg hover:scale-105 transition">Signup Free <svg class="ic w-4 h-4"><use href="#i-arrow"/></svg></a>
        <button type="button" data-open-login class="inline-flex items-center gap-2 rounded-full border border-white/40 hover:bg-white/10 font-bold px-7 py-3 transition">Login</button>
      </div>
    </div>
  </div>
</section>

</main>

<!-- ============================================================
     FOOTER
     ============================================================ -->
<footer class="bg-slate-900 text-slate-300">
  <div class="max-w-7xl mx-auto px-4 py-12 grid md:grid-cols-4 gap-10">
    <div class="md:col-span-2">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-amber-400 to-amber-500 text-slate-900 flex items-center justify-center shadow-md shadow-amber-500/20 flex-none">
          <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="7" width="20" height="14" rx="3"/>
            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
            <polyline points="8 14 11 17 16 11"/>
          </svg>
        </div>
        <div class="leading-none min-w-0">
          <p class="text-xl sm:text-2xl font-extrabold tracking-tight flex items-center">
            <span class="text-amber-400">Job</span><span class="text-emerald-400">Sheba</span>
          </p>
          <span class="block text-[10px] font-semibold uppercase tracking-[0.16em] text-sky-300 mt-1 truncate">
            Job Portal &amp; Career Preparation
          </span>
        </div>
      </div>
      <p class="text-sm text-slate-400 mt-4 max-w-sm leading-relaxed">বিসিএস, শিক্ষক নিবন্ধন, প্রাথমিক সহকারী শিক্ষক, ব্যাংক জবস ও সাব অ্যাসিস্ট্যান্ট ইঞ্জিনিয়ার — সব পরীক্ষার মডেল টেস্ট ও A-Z আবেদন সহায়তা এক জায়গায়।</p>
      <p class="text-sm text-slate-300 mt-3">
        Email: <a href="mailto:support@jobsheba.example.com" class="text-indigo-400 hover:text-indigo-300 underline underline-offset-2 transition">support@jobsheba.example.com</a>
      </p>
    </div>
    <div>
      <h4 class="text-white font-bold mb-3">Explore</h4>
      <ul class="space-y-2 text-sm">
        <li><a href="circulars.php" class="hover:text-white transition">সরকারি সার্কুলার</a></li>
        <li><a href="exam.php" class="hover:text-white transition">Take Exam</a></li>
        <li><a href="leaderboard.php" class="hover:text-white transition">Leaderboard</a></li>
        <li><a href="#faq" class="hover:text-white transition">FAQ</a></li>
        <li><a href="subscription.php" class="hover:text-white transition">Buy Plan</a></li>
      </ul>
    </div>
    <div>
      <h4 class="text-white font-bold mb-3">Support &amp; Account</h4>
      <ul class="space-y-2 text-sm">
        <li><a href="https://wa.me/<?php echo $whatsapp_no; ?>" target="_blank" rel="noopener noreferrer" class="text-emerald-400 hover:text-emerald-300 transition flex items-center gap-1.5"><svg class="ic w-4 h-4"><use href="#i-wa"/></svg> A-Z আবেদন সাপোর্ট</a></li>
        <li><button type="button" data-open-login class="hover:text-white transition">Login</button></li>
        <li><a href="register.php" class="hover:text-white transition">Register</a></li>
        <li><a href="exam_history.php" class="hover:text-white transition">Exam Records</a></li>
      </ul>
    </div>
  </div>
  <div class="border-t border-slate-800">
<<<<<<< HEAD
    <div class="max-w-7xl mx-auto px-4 py-5 flex flex-col lg:flex-row justify-between items-center gap-4 text-xs text-slate-400">
      <div class="flex flex-wrap items-center gap-2.5">
        <span>&copy; 2026 <strong class="text-slate-200 font-semibold">JobSheba</strong>. All rights reserved.</span>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-950/80 text-emerald-300 border border-emerald-700/50 font-medium">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Systems Operational
        </span>
      </div>

      <div class="flex flex-col items-center gap-2">
        <div class="flex flex-wrap items-center justify-center gap-4 text-slate-400">
          <a href="#faq" class="hover:text-white transition">প্রাইভেসি পলিসি</a>
          <span>•</span>
          <a href="#faq" class="hover:text-white transition">ব্যবহারের শর্তাবলী</a>
          <span>•</span>
          <a href="https://wa.me/<?php echo $whatsapp_no; ?>" target="_blank" rel="noopener noreferrer" class="hover:text-white transition">হেল্প ও সাপোর্ট</a>
        </div>
        <div class="social-row">
          <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" aria-label="Facebook" title="Facebook" class="social-btn">
            <svg class="ic w-3.5 h-3.5"><use href="#i-fb"/></svg>
          </a>
          <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" aria-label="Instagram" title="Instagram" class="social-btn">
            <svg class="ic w-3.5 h-3.5"><use href="#i-ig"/></svg>
          </a>
          <a href="https://linkedin.com" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" title="LinkedIn" class="social-btn">
            <svg class="ic w-3.5 h-3.5"><use href="#i-in"/></svg>
          </a>
          <a href="https://youtube.com" target="_blank" rel="noopener noreferrer" aria-label="YouTube" title="YouTube" class="social-btn">
            <svg class="ic w-3.5 h-3.5"><use href="#i-yt"/></svg>
          </a>
          <a href="https://tiktok.com" target="_blank" rel="noopener noreferrer" aria-label="TikTok" title="TikTok" class="social-btn">
            <svg class="ic w-3.5 h-3.5"><use href="#i-tt"/></svg>
          </a>
          <a href="mailto:support@jobsheba.com" class="footer-support-mail">
            <svg class="ic w-3.5 h-3.5"><use href="#i-mail"/></svg>
            <span>support@jobsheba.com</span>
          </a>
        </div>
=======
    <div class="max-w-7xl mx-auto px-4 py-4 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-slate-500">
      <p>&copy; 2026 JobSheba. All rights reserved.</p>

      <!-- Social Icons -->
      <div class="flex items-center gap-2.5" aria-label="Social Media Links">
        <a href="https://facebook.com/example" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-indigo-600 text-slate-300 hover:text-white flex items-center justify-center transition">
          <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M13.5 9H16V6h-2.5C11.6 6 10 7.6 10 9.5V12H8v3h2v6h3v-6h2.2l.8-3H13V9.5c0-.3.2-.5.5-.5z"/></svg>
        </a>
        <a href="https://instagram.com/example" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-pink-600 text-slate-300 hover:text-white flex items-center justify-center transition">
          <svg class="w-4 h-4 fill-none stroke-current" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
        </a>
        <a href="https://linkedin.com/company/example" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-sky-600 text-slate-300 hover:text-white flex items-center justify-center transition">
          <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M6.9 8.5H4V19h2.9V8.5zM5.4 4.5A1.7 1.7 0 1 0 5.4 8a1.7 1.7 0 0 0 0-3.5zM20 13.1c0-3-1.6-4.8-4.2-4.8-1.9 0-2.8 1-3.3 1.8V8.5H9.6V19h2.9v-5.8c0-1.5.3-2.9 2.2-2.9s1.9 1.6 1.9 3V19H20v-5.9z"/></svg>
        </a>
        <a href="https://youtube.com/@example" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-red-600 text-slate-300 hover:text-white flex items-center justify-center transition">
          <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M21.6 7.2a2.9 2.9 0 0 0-2-2C17.8 4.7 12 4.7 12 4.7s-5.8 0-7.6.5a2.9 2.9 0 0 0-2 2A30 30 0 0 0 2 12a30 30 0 0 0 .4 4.8 2.9 2.9 0 0 0 2 2c1.8.5 7.6.5 7.6.5s5.8 0 7.6-.5a2.9 2.9 0 0 0 2-2A30 30 0 0 0 22 12a30 30 0 0 0-.4-4.8zM10 15.2V8.8l5.5 3.2-5.5 3.2z"/></svg>
        </a>
        <a href="https://tiktok.com/@example" target="_blank" rel="noopener noreferrer" aria-label="TikTok" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-600 text-slate-300 hover:text-white flex items-center justify-center transition">
          <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M16.6 3h-2.8v11.3a2.6 2.6 0 1 1-2.6-2.6c.3 0 .6 0 .9.1V9a5.4 5.4 0 1 0 4.5 5.3V8.7a7.4 7.4 0 0 0 4.3 1.4V7.3A4.6 4.6 0 0 1 16.6 3z"/></svg>
        </a>
>>>>>>> 76bf74d07c9fbaf8178fadaddcf859d0ddf9b35d
      </div>

      <p class="font-medium text-slate-400">
        <a href="https://vfctechbd.com" class="hover:text-white transition" target="_blank" rel="noopener noreferrer">Developed by VFC Technologies</a>
      </p>
    </div>
  </div>
</footer>

<a id="waFloat"
   href="https://wa.me/<?php echo $whatsapp_no; ?>?text=<?php echo urlencode('আসসালামু আলাইকুম, আমি সরকারি চাকরির অনলাইন আবেদন ও প্রস্তুতি বিষয়ে সাহায্য চাই।'); ?>"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="WhatsApp-এ কথা বলুন"
   title="WhatsApp Support (+880 1954-819285)">
  <svg viewBox="0 0 32 32" width="28" height="28" fill="currentColor" aria-hidden="true">
    <path d="M16 3C8.82 3 3 8.82 3 16c0 2.3.6 4.55 1.74 6.53L3.1 29l6.65-1.74A12.93 12.93 0 0 0 16 29c7.18 0 13-5.82 13-13S23.18 3 16 3zm0 23.8c-2.06 0-4.08-.55-5.84-1.6l-.42-.25-3.95 1.04 1.06-3.85-.27-.44A10.74 10.74 0 0 1 5.2 16c0-5.96 4.84-10.8 10.8-10.8 5.96 0 10.8 4.84 10.8 10.8 0 5.96-4.84 10.8-10.8 10.8zm5.92-8.1c-.32-.16-1.92-.95-2.22-1.06-.3-.11-.52-.16-.74.16-.22.32-.85 1.06-1.04 1.28-.19.22-.38.24-.7.08-.32-.16-1.36-.5-2.6-1.6-.96-.86-1.61-1.92-1.8-2.24-.19-.32-.02-.5.14-.66.14-.14.32-.38.48-.57.16-.19.21-.32.32-.54.11-.22.05-.41-.03-.57-.08-.16-.74-1.79-1.02-2.45-.27-.64-.54-.55-.74-.56h-.63c-.22 0-.57.08-.87.41-.3.32-1.14 1.11-1.14 2.71 0 1.6 1.17 3.15 1.33 3.37.16.22 2.3 3.51 5.57 4.92.78.34 1.38.54 1.86.69.78.25 1.49.21 2.05.13.63-.09 1.92-.78 2.19-1.54.27-.75.27-1.4.19-1.54-.08-.13-.3-.21-.62-.37z"/>
  </svg>
</a>
<button type="button" id="toTop" class="w-11 h-11 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white shadow-lg flex items-center justify-center" aria-label="উপরে যান">
  <svg class="ic w-5 h-5"><use href="#i-up"/></svg>
</button>

<div id="toast" class="bg-slate-900 text-white text-sm px-5 py-3 rounded-xl shadow-2xl max-w-[90vw] text-center"></div>
<div id="pushNotifPopup" class="fixed inset-0 z-[120] hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="pushNotifTitle">
  <div class="modal-card bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4 relative">
    <button type="button" id="closePushNotifPopup" aria-label="বন্ধ করুন" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center cursor-pointer">
      <svg class="ic w-4 h-4"><use href="#i-x"/></svg>
    </button>

    <div class="flex items-center gap-3">
      <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
        <svg class="ic w-6 h-6"><use href="#i-bell"/></svg>
      </div>
      <div>
        <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Notification Alert</span>
        <h3 id="pushNotifTitle" class="text-base font-bold text-slate-900">মোবাইল নোটিফিকেশন চালু করুন</h3>
      </div>
    </div>

    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
      অনুমতি দিলে নতুন <b>Job Circular</b>, <b>Model Test</b> ও আপডেট সরাসরি আপনার মোবাইলের নোটিফিকেশনে পৌঁছে যাবে।
    </p>

    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 flex items-center justify-between gap-2">
      <span>বর্তমান স্ট্যাটাস:</span>
      <strong id="pushNotifStatusText" class="text-amber-600">অপেক্ষমাণ</strong>
    </div>

    <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
      <button type="button" id="allowPushNotifBtn" class="shine flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-md transition cursor-pointer">
        অনুমতি দিন (Allow)
      </button>
      <button type="button" id="dismissPushNotifBtn" class="py-3 px-4 rounded-xl border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs sm:text-sm font-semibold transition cursor-pointer">
        পরে দেখব
      </button>
    </div>
  </div>
</div>
<!-- ============================================================
     WHATSAPP A-TO-Z SUPPORT & PAYMENT MODAL
     ============================================================ -->
<div id="applyHelpModal" class="fixed inset-0 z-[110] hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" role="dialog" aria-modal="true">
  <div class="modal-card bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-100 space-y-4 relative">
    
    <button type="button" onclick="closeApplyHelpModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center">
      <svg class="ic w-4 h-4"><use href="#i-x"/></svg>
    </button>

    <div class="flex items-center gap-3">
      <div class="w-11 h-11 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
        <svg class="ic w-6 h-6"><use href="#i-wa"/></svg>
      </div>
      <div>
        <h3 class="text-base font-bold text-slate-800">A-to-Z আবেদন সহায়তা</h3>
        <p class="text-xs text-slate-500">কোনো ঝামেলা ছাড়াই নির্ভুলভাবে আবেদন করুন</p>
      </div>
    </div>

    <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/70">
      <span class="text-[10px] font-bold text-slate-400 uppercase block">নির্বাচিত সার্কুলার:</span>
      <p id="modalCircularTitle" class="text-xs font-bold text-indigo-700 mt-0.5"></p>
    </div>

    <div class="space-y-2.5 text-xs text-slate-600">
      <p class="font-bold text-slate-800">কীভাবে আবেদন ও পেমেন্ট করবেন?</p>
      <ul class="space-y-2">
        <li class="flex items-start gap-2">
          <span class="w-5 h-5 rounded-full bg-indigo-100 text-indigo-700 font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">১</span>
          <span>নিচের বাটনে ক্লিক করে WhatsApp-এ আপনার <b>ছবি, স্বাক্ষর ও শিক্ষাগত তথ্য</b> পাঠান।</span>
        </li>
        <li class="flex items-start gap-2">
          <span class="w-5 h-5 rounded-full bg-indigo-100 text-indigo-700 font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">২</span>
          <span>আমরা ফর্ম পূরণ করে আপনাকে <b>Draft Copy</b> দেখাবো। সব তথ্য ঠিক থাকলে পেমেন্ট করবেন।</span>
        </li>
        <li class="flex items-start gap-2">
          <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">৩</span>
          <span><b>পেমেন্ট পদ্ধতি:</b> সরকারি আবেদন ফি + সামান্য সার্ভিস চার্জ আমাদের <b>bKash / Nagad</b> নম্বরে পাঠাবেন। পেমেন্টের পরপরই ফাইনাল <b>Applicant Copy</b> পেয়ে যাবেন।</span>
        </li>
      </ul>
    </div>

    <div class="pt-2">
      <a id="whatsappDirectLink" href="#" target="_blank" rel="noopener noreferrer" 
         class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-md shadow-emerald-600/20 transition flex items-center justify-center gap-2">
        <svg class="ic w-4 h-4"><use href="#i-wa"/></svg>
        <span>WhatsApp-এ মেসেজ পাঠান (+880 1954-819285)</span>
      </a>
    </div>
  </div>
</div>

<!-- ============================================================
     LOGIN MODAL (with Forgot Password "i" info & OTP reset flow)
     ============================================================ -->
<div id="loginModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" role="dialog" aria-modal="true" aria-label="Login">
  <div class="modal-card relative w-full max-w-4xl bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden grid md:grid-cols-2 max-h-[92vh] overflow-y-auto">
    <button type="button" id="closeLogin" class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center" aria-label="বন্ধ করুন"><svg class="ic w-4 h-4"><use href="#i-x"/></svg></button>

    <div class="hidden md:flex flex-col justify-center items-center bg-gradient-to-br from-slate-900 to-emerald-900 p-8 text-white relative">
      <div class="absolute inset-0 dots opacity-10"></div>
      <div class="relative z-10 text-center">
        <div class="floaty w-24 h-24 bg-white/10 rounded-full flex items-center justify-center mx-auto mb-6 backdrop-blur-sm border border-white/20"><svg class="ic w-10 h-10 text-indigo-100"><use href="#i-laptop"/></svg></div>
        <h2 class="text-2xl font-bold mb-2">Examination Portal</h2>
        <p class="text-indigo-200 text-sm max-w-xs leading-relaxed">Log in to access your dashboard, complete assessments, and review results.</p>
      </div>
    </div>

    <div class="p-6 sm:p-10 flex flex-col justify-center">
      <!-- Login View -->
      <div id="modalLoginView">
        <div class="mb-6">
          <h2 class="text-2xl font-bold text-slate-900 tracking-tight">User Login</h2>
          <p class="text-slate-500 text-sm mt-1">Please enter your credentials to continue</p>
        </div>

        <div id="loginNotice" class="hidden mb-5 bg-indigo-50 border border-indigo-200 text-indigo-800 px-4 py-3 rounded-lg text-sm leading-relaxed flex gap-2">
          <svg class="ic w-5 h-5 mt-0.5 text-indigo-600"><use href="#i-lock"/></svg>
          <span id="loginNoticeText"></span>
        </div>

        <form action="" method="post" class="space-y-4" id="loginForm">
          <input type="hidden" name="redirect" id="redirect" value="">
          <div>
            <label for="email" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Email Address</label>
            <div class="flex items-center border border-slate-300 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 bg-slate-50">
              <span class="px-3.5 text-slate-400"><svg class="ic w-4 h-4"><use href="#i-mail"/></svg></span>
              <input name="email" type="text" id="email" placeholder="example@domain.com" class="w-full py-2.5 pr-4 bg-transparent text-sm text-slate-800 focus:outline-none border-none outline-none">
            </div>
          </div>
          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label for="password" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider">Password</label>
              <div class="inline-flex items-center gap-1.5">
                <button type="button" id="openModalForgotBtn" class="text-xs font-bold text-amber-600 hover:underline">Forgot Password?</button>
                <button type="button" id="toggleForgotInfoBtn" title="পাসওয়ার্ড রিসেট তথ্য" aria-label="পাসওয়ার্ড রিসেট তথ্য" class="w-5 h-5 rounded-full bg-slate-100 hover:bg-emerald-100 text-slate-600 hover:text-emerald-700 inline-flex items-center justify-center text-[11px] font-bold transition">
                  <svg class="ic w-3.5 h-3.5"><use href="#i-info"/></svg>
                </button>
              </div>
            </div>
            <div id="forgotInfoBanner" class="hidden mb-2 p-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800 leading-relaxed">
              <strong>Forgot Password নিয়ম:</strong> আপনার রেজিস্টার্ড ইমেইলে ৬-সংখ্যার <strong>OTP</strong> পাঠানো হবে। OTP ভেরিফাই হওয়ার পরই নতুন পাসওয়ার্ড সেট করতে পারবেন।
            </div>
            <div class="flex items-center border border-slate-300 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 bg-slate-50">
              <span class="px-3.5 text-slate-400"><svg class="ic w-4 h-4"><use href="#i-lock"/></svg></span>
              <input name="password" type="password" id="password" placeholder="••••••••" class="w-full py-2.5 pr-2 bg-transparent text-sm text-slate-800 focus:outline-none border-none outline-none">
              <button type="button" data-toggle-pass="password" aria-label="পাসওয়ার্ড দেখুন বা লুকান" title="পাসওয়ার্ড দেখুন বা লুকান" class="px-3 py-2 text-slate-400 hover:text-emerald-600 focus:outline-none cursor-pointer">
                <svg class="ic w-4 h-4"><use href="#i-eye"/></svg>
              </button>
            </div>
          </div>
          <div class="pt-2">
            <input type="submit" id="loginsubmit" value="Login" class="shine w-full bg-emerald-600 hover:bg-emerald-700 text-white font-medium py-2.5 rounded-lg transition shadow-md hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 text-sm cursor-pointer">
          </div>
        </form>

        <p class="text-center text-sm text-slate-500 mt-6">New User? <a href="register.php" class="font-semibold text-indigo-600 hover:underline">Signup Free</a></p>

        <div class="mt-4 space-y-2">
          <div class="empty bg-amber-50 border border-amber-200 text-amber-700 px-4 py-2.5 rounded-lg text-xs font-medium flex items-center gap-2" style="display:none;">Field must not be empty!</div>
          <div class="error bg-rose-50 border border-rose-200 text-rose-700 px-4 py-2.5 rounded-lg text-xs font-medium flex items-center gap-2" style="display:none;">Email or Password not matched!</div>
          <div class="disable bg-slate-100 border border-slate-300 text-slate-700 px-4 py-2.5 rounded-lg text-xs font-medium flex items-center gap-2" style="display:none;">User Id disabled!</div>
        </div>
      </div>

      <!-- Forgot Password with Email OTP View inside Modal -->
      <div id="modalForgotView" class="hidden">
        <div class="mb-4">
          <h2 class="text-xl font-bold text-slate-900 tracking-tight">Forgot Password (OTP Verification)</h2>
          <p class="text-slate-500 text-xs mt-1">প্রথমে ইমেইলে OTP পাঠান ও ভেরিফাই করুন, তারপর নতুন পাসওয়ার্ড দিন</p>
        </div>

        <div id="modalOtpFeedback" class="hidden mb-3 px-3.5 py-2.5 rounded-lg text-xs font-semibold"></div>

        <!-- Step 1: Email & Send OTP -->
        <div id="modalOtpStep1" class="space-y-3">
          <div>
            <label for="mForgotEmail" class="block text-xs font-semibold text-slate-600 mb-1">Registered Email</label>
            <input type="email" id="mForgotEmail" placeholder="example@domain.com" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-slate-50 text-sm text-slate-800">
          </div>
          <button type="button" id="mSendOtpBtn" class="w-full py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition cursor-pointer">
            Send Email OTP
          </button>
        </div>

        <!-- Step 2: Verify OTP -->
        <div id="modalOtpStep2" class="hidden space-y-3 mt-3 pt-3 border-t border-slate-200">
          <div>
            <label for="mOtpCode" class="block text-xs font-semibold text-slate-600 mb-1">Enter 6-Digit Email OTP</label>
            <input type="text" id="mOtpCode" maxlength="6" placeholder="৬ ডিজিটের OTP" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-slate-50 text-sm text-slate-800 tracking-widest font-bold">
          </div>
          <button type="button" id="mVerifyOtpBtn" class="w-full py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition cursor-pointer">
            Verify OTP
          </button>
        </div>

        <!-- Step 3: Set New Password after OTP Verified -->
        <div id="modalOtpStep3" class="hidden space-y-3 mt-3 pt-3 border-t border-slate-200">
          <div>
            <label for="mNewPass" class="block text-xs font-semibold text-slate-600 mb-1">New Password</label>
            <div class="flex items-center border border-slate-300 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 bg-slate-50">
              <input type="password" id="mNewPass" placeholder="নতুন পাসওয়ার্ড" class="w-full px-3.5 py-2.5 bg-transparent text-sm text-slate-800 focus:outline-none">
              <button type="button" data-toggle-pass="mNewPass" aria-label="পাসওয়ার্ড দেখুন বা লুকান" title="পাসওয়ার্ড দেখুন বা লুকান" class="px-3 py-2 text-slate-400 hover:text-emerald-600 focus:outline-none cursor-pointer">
                <svg class="ic w-4 h-4"><use href="#i-eye"/></svg>
              </button>
            </div>
          </div>
          <div>
            <label for="mConfPass" class="block text-xs font-semibold text-slate-600 mb-1">Confirm New Password</label>
            <div class="flex items-center border border-slate-300 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 bg-slate-50">
              <input type="password" id="mConfPass" placeholder="আবার নতুন পাসওয়ার্ড দিন" class="w-full px-3.5 py-2.5 bg-transparent text-sm text-slate-800 focus:outline-none">
              <button type="button" data-toggle-pass="mConfPass" aria-label="পাসওয়ার্ড দেখুন বা লুকান" title="পাসওয়ার্ড দেখুন বা লুকান" class="px-3 py-2 text-slate-400 hover:text-emerald-600 focus:outline-none cursor-pointer">
                <svg class="ic w-4 h-4"><use href="#i-eye"/></svg>
              </button>
            </div>
          </div>
          <button type="button" id="mResetPassBtn" class="w-full py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition cursor-pointer">
            Update Password
          </button>
        </div>

        <div class="mt-5 text-center">
          <button type="button" id="backToModalLoginBtn" class="text-xs font-bold text-indigo-600 hover:underline cursor-pointer">
            ← Back to Login
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const $  = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const toBn = n => String(n).replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]);
const icon = (id, cls = 'w-5 h-5') => `<svg class="ic ${cls}"><use href="#i-${id}"/></svg>`;

document.addEventListener('click', e => {
  const btn = e.target.closest('[data-toggle-pass]');
  if (!btn) return;
  const input = document.getElementById(btn.getAttribute('data-toggle-pass'));
  if (!input) return;
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  const useEl = btn.querySelector('use');
  if (useEl) useEl.setAttribute('href', show ? '#i-eye-off' : '#i-eye');
  btn.setAttribute('aria-pressed', String(show));
});

const THEME_KEY = 'oes-theme';
function setTheme(theme, persist = true) {
  const next = theme === 'dark' ? 'dark' : 'light';
  document.documentElement.dataset.theme = next;
  document.querySelectorAll('[data-theme-toggle]').forEach(button => {
    const iconName = next === 'dark' ? 'sun' : 'moon';
    const label = next === 'dark' ? 'Switch to light mode' : 'Switch to dark mode';
    const iconNode = button.querySelector('[data-theme-icon]');
    if (iconNode) iconNode.innerHTML = `<use href="#i-${iconName}"></use>`;
    button.setAttribute('aria-label', label);
    button.setAttribute('title', label);
    button.setAttribute('aria-pressed', String(next === 'dark'));
  });
  if (persist) {
    try { localStorage.setItem(THEME_KEY, next); } catch (e) {}
  }
}
setTheme(document.documentElement.dataset.theme || 'light', false);
document.querySelectorAll('[data-theme-toggle]').forEach(button => {
  button.addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    setTheme(next, true);
  });
});

function openApplyHelpModal(circularTitle) {
  const whatsappNumber = "<?php echo $whatsapp_no; ?>";
  $('#modalCircularTitle').innerText = circularTitle;
  const message = `আসসালামু আলাইকুম, আমি '${circularTitle}' সার্কুলারে আপনাদের মাধ্যমে A-to-Z আবেদন করতে চাই। কী কী তথ্য লাগবে এবং পেমেন্ট প্রসেসটি জানাবেন।`;
  const whatsappUrl = `https://wa.me/${whatsappNumber}?text=${encodeURIComponent(message)}`;
  $('#whatsappDirectLink').href = whatsappUrl;
  $('#applyHelpModal').classList.add('show');
  //document.body.style.overflow = 'hidden';
}

function closeApplyHelpModal() {
  $('#applyHelpModal').classList.remove('show');
  document.body.style.overflow = '';
}

$('#applyHelpModal').addEventListener('click', e => {
  if (e.target === $('#applyHelpModal')) closeApplyHelpModal();
});
document.addEventListener('click', e => {
  const trigger = e.target.closest('[data-circular-title]');
  if (trigger) openApplyHelpModal(trigger.dataset.circularTitle || 'নির্বাচিত সার্কুলার');
});

const CATS = [
  { id: 1, group: 'govt',    tone: 'indigo',  ic: 'book',   title: 'বিসিএস প্রিলিমিনারি',        short: 'বিসিএস প্রিলিমিনারি সিলেবাস অনুযায়ী বিষয়ভিত্তিক ও পূর্ণাঙ্গ প্রশ্নব্যাংক মডেল টেস্ট।' },
  { id: 2, group: 'teacher', tone: 'emerald', ic: 'bank',   title: 'শিক্ষক নিবন্ধন (NTRCA)',     short: 'শিক্ষক নিবন্ধন (NTRCA) সিলেবাস অনুযায়ী বিষয়ভিত্তিক ও পূর্ণাঙ্গ প্রশ্নব্যাংক মডেল টেস্ট।' },
  { id: 3, group: 'teacher', tone: 'amber',   ic: 'cap',    title: 'প্রাথমিক সহকারী শিক্ষক',    short: 'প্রাথমিক সহকারী শিক্ষক সিলেবাস অনুযায়ী বিষয়ভিত্তিক ও পূর্ণাঙ্গ প্রশ্নব্যাংক মডেল টেস্ট।' },
  { id: 4, group: 'bank',    tone: 'indigo',  ic: 'wallet', title: 'ব্যাংক জবস',                 short: 'ব্যাংক জবস সিলেবাস অনুযায়ী বিষয়ভিত্তিক ও পূর্ণাঙ্গ প্রশ্নব্যাংক মডেল টেস্ট।' },
  { id: 5, group: 'eng',     tone: 'emerald', ic: 'wrench', title: 'Sub Assistant Engineer',     short: 'Sub Assistant Engineer সিলেবাস অনুযায়ী বিষয়ভিত্তিক ও পূর্ণাঙ্গ প্রশ্নব্যাংক মডেল টেস্ট।' },
];
const DUR = {
  '3_months': { label: '৩ মাস',  price: 500,  monthly: 166 },
  '6_months': { label: '৬ মাস',  price: 900,  monthly: 150 },
  '1_year':   { label: '১ বছর', price: 1500, monthly: 125 },
};
const TONE = {
  indigo:  { grad: 'from-slate-800 to-slate-950',  text: 'text-emerald-700',  btn: 'bg-emerald-600 hover:bg-emerald-700',   tile: 'bg-emerald-100 text-emerald-700' },
  emerald: { grad: 'from-emerald-500 to-emerald-700', text: 'text-emerald-600', btn: 'bg-emerald-600 hover:bg-emerald-700', tile: 'bg-emerald-100 text-emerald-600' },
  amber:   { grad: 'from-amber-500 to-orange-600',    text: 'text-amber-600',   btn: 'bg-amber-500 hover:bg-amber-600',     tile: 'bg-amber-100 text-amber-600' },
};

const SLIDES = [
  { bg: 'from-slate-950 via-slate-900 to-emerald-950', cat: 'বিসিএস প্রিলিমিনারি', title: 'চাকরির প্রস্তুতিতে এগিয়ে থাকুন আরও এক ধাপ',
    desc: 'BCS, NTRCA, Primary, Bank Jobs ও Engineering পরীক্ষার জন্য Subject-wise Practice এবং Full Model Test দিয়ে প্রস্তুতি নিন নিজের গতিতে।',
    q: 'বাংলাদেশের মুক্তিযুদ্ধ কত সালে শুরু হয়?', opts: ['১৯৭০', '১৯৭১', '১৯৭২', '১৯৭৫'], ans: 1, w: '24%', n: 12 },
  { bg: 'from-emerald-800 via-teal-800 to-slate-950', cat: 'শিক্ষক নিবন্ধন (NTRCA)', title: 'NTRCA প্রস্তুতি হোক আরও গোছানো',
    desc: 'শিক্ষক নিবন্ধন সিলেবাস ধরে বিষয়ভিত্তিক পরীক্ষা দিন, আর পূর্ণাঙ্গ মডেল টেস্টে নিজেকে যাচাই করুন।',
    q: '‘বলাকা’ কাব্যগ্রন্থের রচয়িতা কে?', opts: ['কাজী নজরুল ইসলাম', 'জীবনানন্দ দাশ', 'রবীন্দ্রনাথ ঠাকুর', 'সুকান্ত ভট্টাচার্য'], ans: 2, w: '38%', n: 19 },
  { bg: 'from-slate-900 via-emerald-900 to-teal-800', cat: 'প্রাথমিক সহকারী শিক্ষক', title: 'Primary Teacher নিয়োগ পরীক্ষার প্রস্তুতি',
    desc: 'প্রাথমিক সহকারী শিক্ষক সিলেবাসের প্রতিটি বিষয়ে প্রশ্নব্যাংক ভিত্তিক মডেল টেস্ট।',
    q: '৭ × ৮ = কত?', opts: ['৫৪', '৫৬', '৬৩', '৬৪'], ans: 1, w: '16%', n: 8 },
  { bg: 'from-slate-950 via-indigo-950 to-emerald-900', cat: 'ব্যাংক জবস', title: 'Bank Job পরীক্ষায় নিজের দক্ষতা যাচাই করুন',
    desc: 'ব্যাংক জবস সিলেবাস অনুযায়ী বিষয়ভিত্তিক ও পূর্ণাঙ্গ পরীক্ষায় গতি ও নির্ভুলতা বাড়ান।',
    q: '২০০ টাকার ১৫% কত?', opts: ['২০ টাকা', '৩০ টাকা', '৪০ টাকা', '৫০ টাকা'], ans: 1, w: '46%', n: 23 },
  { bg: 'from-teal-900 via-emerald-900 to-slate-950', cat: 'Sub Assistant Engineer', title: 'Engineering Job Preparation শুরু করুন',
    desc: 'সিলেবাস অনুযায়ী বিষয়ভিত্তিক ও পূর্ণাঙ্গ প্রশ্নব্যাংক মডেল টেস্টে প্রস্তুতি সম্পূর্ণ করুন।',
    q: 'ওহমের সূত্র অনুযায়ী ভোল্টেজ (V) = ?', opts: ['I ÷ R', 'I × R', 'R ÷ I', 'I + R'], ans: 1, w: '30%', n: 15 },
];
const LETTERS = ['ক', 'খ', 'গ', 'ঘ'];

function slideHTML(s, idx) {
  const opts = s.opts.map((o, i) => `
    <div class="opt ${i === s.ans ? 'ok' : ''} flex items-center gap-3 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-700">
      <span class="w-7 h-7 rounded-full bg-slate-100 text-slate-600 text-xs font-bold flex items-center justify-center flex-none">${LETTERS[i]}</span>
      <span class="flex-1">${o}</span>
      ${i === s.ans ? `<span class="tick text-emerald-600">${icon('checkc', 'w-5 h-5')}</span>` : ''}
    </div>`).join('');
  return `
  <div class="slide ${idx === 0 ? 'active' : ''} bg-gradient-to-br ${s.bg} text-white relative overflow-hidden">
    <div class="absolute inset-0 dots opacity-10"></div>
    <div class="blob w-44 h-44 bg-white/10 -top-12 -left-10"></div>
    <div class="blob w-64 h-64 bg-white/10 bottom-0 right-1/3" style="animation-delay:-2s"></div>
    <div class="relative max-w-7xl mx-auto px-4 pt-12 pb-20 lg:pt-16 lg:pb-24 grid lg:grid-cols-2 gap-10 items-center">
      <div>
        <span class="a inline-flex items-center gap-2 bg-white/15 border border-white/25 rounded-full px-4 py-1.5 text-xs font-semibold backdrop-blur" style="--i:0">${icon('star', 'w-3.5 h-3.5')} ${s.cat}</span>
        <h2 class="a mt-5 text-3xl sm:text-4xl lg:text-5xl font-bold leading-tight tracking-tight" style="--i:1">${s.title}</h2>
        <p class="a mt-4 text-indigo-100 text-base sm:text-lg max-w-lg leading-relaxed" style="--i:2">${s.desc}</p>
        <div class="a mt-8 flex flex-wrap gap-3" style="--i:3">
          <a href="register.php" class="shine hero-signup inline-flex items-center gap-2 rounded-full bg-white text-emerald-800 font-bold px-7 py-3 shadow-lg hover:scale-105 transition">Free Signup ${icon('arrow', 'w-4 h-4')}</a>
          <a href="#live-circulars" class="inline-flex items-center gap-2 rounded-full border border-white/40 hover:bg-white/10 font-semibold px-7 py-3 transition">Job Circulars & Support</a>
        </div>
        <div class="a hero-proof" style="--i:4">
          <span>${icon('checkc', 'w-4 h-4')} Subject-wise Practice</span>
          <span>${icon('checkc', 'w-4 h-4')} Full Model Tests</span>
          <span>${icon('checkc', 'w-4 h-4')} Result & Leaderboard</span>
        </div>
      </div>
      <div class="card-in hidden lg:block">
        <div class="floaty max-w-md ml-auto bg-white text-slate-800 rounded-2xl shadow-2xl p-5">
          <div class="flex items-center justify-between mb-3">
            <div><p class="text-sm font-bold text-slate-900">Model Test 01</p><p class="text-xs text-slate-500">${s.cat}</p></div>
            <span class="flex items-center gap-1.5 bg-rose-50 text-rose-600 rounded-full px-3 py-1 text-xs font-bold">${icon('clock', 'w-3.5 h-3.5')} <span class="timer">৩৯:৫৯</span></span>
          </div>
          <div class="h-1.5 rounded-full bg-slate-100 mb-1"><div class="pbar h-1.5 rounded-full bg-indigo-600" style="--w:${s.w}"></div></div>
          <p class="text-[11px] text-slate-400 mb-4">Question ${toBn(s.n)} / ${toBn(50)}</p>
          <p class="font-bold text-slate-900 mb-3">${s.q}</p>
          <div class="space-y-2">${opts}</div>
        </div>
      </div>
    </div>
  </div>`;
}

const slidesEl = $('#slides'), dotsEl = $('#dots');
slidesEl.innerHTML = SLIDES.map(slideHTML).join('');
dotsEl.innerHTML = SLIDES.map((_, i) => `<button type="button" class="dot ${i === 0 ? 'active' : ''}" aria-label="স্লাইড ${toBn(i + 1)}"><i></i></button>`).join('');
let cur = 0, solveTimer;
function go(n) {
  const S = $$('.slide'), D = $$('.dot');
  S[cur].classList.remove('active', 'solved'); D[cur].classList.remove('active');
  cur = (n + S.length) % S.length;
  S[cur].classList.add('active'); D[cur].classList.add('active');
  clearTimeout(solveTimer);
  solveTimer = setTimeout(() => S[cur].classList.add('solved'), 1800);
}
solveTimer = setTimeout(() => $$('.slide')[0].classList.add('solved'), 2200);
$('#next').onclick = () => go(cur + 1);
$('#prev').onclick = () => go(cur - 1);
dotsEl.addEventListener('click', e => { const b = e.target.closest('.dot'); if (b) go($$('.dot').indexOf(b)); });
dotsEl.addEventListener('animationend', e => { if (e.target.matches('.dot.active i') && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) go(cur + 1); });
let tx = 0;
$('#hero').addEventListener('touchstart', e => tx = e.touches[0].clientX, { passive: true });
$('#hero').addEventListener('touchend', e => { const d = e.changedTouches[0].clientX - tx; if (Math.abs(d) > 50) go(cur + (d < 0 ? 1 : -1)); }, { passive: true });

let secs = 39 * 60 + 59;
setInterval(() => {
  secs = secs > 0 ? secs - 1 : 39 * 60 + 59;
  const t = toBn(String(Math.floor(secs / 60)).padStart(2, '0') + ':' + String(secs % 60).padStart(2, '0'));
  $$('.timer').forEach(el => el.textContent = t);
}, 1000);

const tickItems = ['বিসিএস প্রিলিমিনারি', 'শিক্ষক নিবন্ধন (NTRCA)', 'প্রাথমিক সহকারী শিক্ষক', 'ব্যাংক জবস', 'Sub Assistant Engineer', 'সরকারি সার্কুলার ও A-Z আবেদন'];
const tickHTML = tickItems.map(t => `<span class="flex items-center gap-3 px-6 whitespace-nowrap">${icon('star', 'w-3.5 h-3.5 text-amber-400')} ${t}</span>`).join('');
$('#marquee').innerHTML = tickHTML + tickHTML;

const gridEl = $('#grid');
function cardHTML(c, i, dur) {
  const t = TONE[c.tone], d = DUR[dur];
  const feats = [
    'সিলেবাস অনুযায়ী বিষয়ভিত্তিক পরীক্ষা',
    'পূর্ণাঙ্গ প্রশ্নব্যাংক মডেল টেস্ট',
    'পেমেন্টের সাথে সাথে সব পরীক্ষা একটিভ',
    'ফলাফল Exam Records-এ সংরক্ষণ',
    'Leaderboard-এ অবস্থান জানার সুযোগ',
  ];
  if (c.free) {
    return `
    <div class="pop" style="--d:${i * 90}ms"><article class="course-card h-full bg-white rounded-2xl border border-slate-200 shadow-md hover:shadow-2xl hover:-translate-y-2 transition-all duration-300 overflow-hidden flex flex-col">
      <div class="relative h-36 bg-gradient-to-br from-emerald-700 to-teal-900 text-white overflow-hidden flex items-center justify-center">
        <div class="absolute inset-0 dots opacity-10"></div><div class="absolute -right-6 -top-6 w-28 h-28 rounded-full bg-white/10"></div>
        <div class="card-icon relative w-16 h-16 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center">${icon('brief', 'w-8 h-8')}</div>
        <span class="absolute top-3 right-3 text-[11px] font-bold bg-amber-500 rounded-full px-3 py-0.5">A-Z সাপোর্টসহ</span>
      </div>
      <div class="p-5 flex-1 flex flex-col">
        <h3 class="text-lg font-bold text-slate-900 mb-3">${c.title}</h3>
        <ul class="space-y-2 text-sm text-slate-600 mb-4 flex-1">
          <li class="flex gap-2">${icon('check', 'w-4 h-4 mt-0.5 text-emerald-600')} লগইন ছাড়াই সকল সার্কুলার দেখা যায়</li>
          <li class="flex gap-2">${icon('check', 'w-4 h-4 mt-0.5 text-emerald-600')} WhatsApp-এ A-to-Z আবেদন সহায়তা</li>
        </ul>
        <div class="border-t border-dashed border-slate-200 pt-3"><span class="text-2xl font-black text-emerald-700">ফ্রি ব্রাউজিং</span></div>
      </div>
      <div class="px-5 pb-5"><a href="circulars.php" class="shine block text-center rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 transition">সব সার্কুলার দেখুন</a></div>
    </article></div>`;
  }
  return `
    <div class="pop" style="--d:${i * 90}ms"><article class="course-card h-full bg-white rounded-2xl border border-slate-200 shadow-md hover:shadow-2xl hover:-translate-y-2 transition-all duration-300 overflow-hidden flex flex-col">
      <div class="relative h-36 bg-gradient-to-br ${t.grad} text-white overflow-hidden flex items-center justify-center">
        <div class="absolute inset-0 dots opacity-10"></div><div class="absolute -right-6 -top-6 w-28 h-28 rounded-full bg-white/10"></div><div class="absolute -left-8 -bottom-10 w-32 h-32 rounded-full bg-white/10"></div>
        <div class="card-icon relative w-16 h-16 rounded-2xl bg-white/15 border border-white/25 backdrop-blur flex items-center justify-center">${icon(c.ic, 'w-8 h-8')}</div>
        <span class="absolute top-3 right-3 text-[11px] font-bold bg-white/20 rounded-full px-3 py-0.5">বিষয়ভিত্তিক পরীক্ষা</span>
      </div>
      <div class="p-5 flex-1 flex flex-col">
        <h3 class="text-lg font-bold text-slate-900 mb-3">${c.title}</h3>
        <ul class="space-y-2 text-sm text-slate-600 mb-4 flex-1">${feats.map(f => `<li class="flex gap-2">${icon('check', `w-4 h-4 mt-0.5 ${t.text}`)} ${f}</li>`).join('')}</ul>
        <div class="flex items-end justify-between border-t border-dashed border-slate-200 pt-3">
          <div><span class="text-xs text-slate-400">${d.label}-এর জন্য</span><div class="text-2xl font-black ${t.text}">৳ ${toBn(d.price.toLocaleString('en-US'))}</div></div>
          <span class="text-xs text-slate-400 pb-1">প্রতি মাসে ৳ ${toBn(d.monthly)}</span>
        </div>
      </div>
      <div class="px-5 pb-5 flex gap-2">
        <a href="#plans" data-protect="বিস্তারিত দেখতে" class="flex-1 text-center rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 font-bold py-2.5 text-sm transition">বিস্তারিত</a>
        <a href="checkout.php?category_id=${c.id}&plan=${dur}&amount=${d.price}" class="shine flex-1 text-center rounded-xl ${t.btn} text-white font-bold py-2.5 text-sm shadow-md transition">Enroll Now</a>
      </div>
    </article></div>`;
}
const ALL = [...CATS, { id: 0, group: 'govt', free: true, title: 'সরকারি সার্কুলার ও আবেদন' }];
function renderCards() {
  const g = $('#fGroup').value, dur = $('#fDur').value, q = $('#fSearch').value.trim().toLowerCase();
  const list = ALL.filter(c => (g === 'all' || c.group === g) && (!q || c.title.toLowerCase().includes(q)));
  gridEl.innerHTML = list.map((c, i) => cardHTML(c, i, dur)).join('');
  $('#notFound').classList.toggle('hidden', list.length > 0);
}
['fGroup', 'fDur'].forEach(id => $('#' + id).addEventListener('change', renderCards));
$('#fSearch').addEventListener('input', renderCards);
renderCards();

const TILES = [
  { ic: 'wa',     t: 'A-Z আবেদন সাপোর্ট',       s: 'WhatsApp-এ নির্ভুল আবেদন',      href: '#live-circulars', c: 'bg-emerald-100 text-emerald-600' },
  { ic: 'brief',  t: 'সরকারি সার্কুলার',        s: 'সকল চলমান নিয়োগ বিজ্ঞপ্তি',       href: 'circulars.php',   c: 'bg-indigo-100 text-indigo-600' },
  { ic: 'file',   t: 'Take Exam',              s: 'সরাসরি পরীক্ষা শুরু',            href: 'exam.php',        c: 'bg-amber-100 text-amber-600' },
  { ic: 'book',   t: 'বিষয়ভিত্তিক পরীক্ষা',    s: 'একটি বিষয় ধরে অনুশীলন',         href: '#courses', protect: 'বিষয়ভিত্তিক পরীক্ষা দেখতে', c: 'bg-emerald-100 text-emerald-600' },
  { ic: 'chart',  t: 'পূর্ণাঙ্গ মডেল টেস্ট',    s: 'পুরো সিলেবাসে যাচাই',            href: '#courses', protect: 'পূর্ণাঙ্গ মডেল টেস্ট দেখতে', c: 'bg-indigo-100 text-indigo-600' },
  { ic: 'clock',  t: 'Exam Records',           s: 'আগের সব পরীক্ষার ফল',           href: 'exam_history.php', c: 'bg-amber-100 text-amber-600' },
  { ic: 'trophy', t: 'Leaderboard',            s: 'অন্যদের সাথে অবস্থান মিলান',     href: 'leaderboard.php',  c: 'bg-emerald-100 text-emerald-600' },
  { ic: 'zap',    t: 'দ্রুত একটিভেশন',         s: 'পেমেন্টের সাথে সাথে চালু',       href: 'subscription.php', c: 'bg-indigo-100 text-indigo-600' },
];
$('#tiles').innerHTML = TILES.map((x, i) => `
  <a href="${x.href}" ${x.protect ? `data-protect="${x.protect}"` : ''} class="tile reveal group block bg-white rounded-2xl border border-slate-200 p-5 text-center shadow-sm hover:shadow-xl hover:-translate-y-1.5 hover:border-indigo-300 transition-all duration-300" style="--d:${(i % 4) * 90}ms">
    <div class="tile-ic w-14 h-14 mx-auto rounded-2xl ${x.c} flex items-center justify-center mb-3">${icon(x.ic, 'w-7 h-7')}</div>
    <h4 class="font-bold text-slate-800 text-sm sm:text-base">${x.t}</h4>
    <p class="text-xs text-slate-500 mt-1">${x.s}</p>
  </a>`).join('');

function runCount(el) {
  const to = +el.dataset.count, pre = el.dataset.pre || '', suf = el.dataset.suf || '';
  let s = null;
  (function f(t) {
    if (!s) s = t;
    const p = Math.min((t - s) / 1600, 1), e = 1 - Math.pow(1 - p, 3);
    el.textContent = pre + toBn(Math.round(to * e)) + suf;
    if (p < 1) requestAnimationFrame(f);
  })(performance.now());
}
const io = new IntersectionObserver(es => es.forEach(e => {
  if (!e.isIntersecting) return;
  e.target.classList.add('in');
  $$('[data-count]', e.target).forEach(runCount);
  io.unobserve(e.target);
}), { threshold: .18 });
$$('.reveal').forEach(el => io.observe(el));

const header = $('#header'), prog = $('#progress'), toTop = $('#toTop');
addEventListener('scroll', () => {
  const y = scrollY, max = document.documentElement.scrollHeight - innerHeight;
  header.classList.toggle('scrolled', y > 8);
  prog.style.transform = `scaleX(${max > 0 ? y / max : 0})`;
  toTop.classList.toggle('show', y > 500);
}, { passive: true });
toTop.onclick = () => scrollTo({ top: 0, behavior: 'smooth' });

const burger = $('#burger'), mnav = $('#mnav');
burger.onclick = () => {
  const open = burger.classList.toggle('open');
  mnav.classList.toggle('open', open);
  burger.setAttribute('aria-expanded', open);
};
mnav.addEventListener('click', e => { if (e.target.closest('a')) { burger.classList.remove('open'); mnav.classList.remove('open'); burger.setAttribute('aria-expanded', 'false'); } });

/* ==========================================================
   Login modal, Forgot "i" banner & OTP Reset flow
   ========================================================== */
const modal = $('#loginModal');
function switchModalView(viewName) {
  const loginV = $('#modalLoginView');
  const forgotV = $('#modalForgotView');
  if (viewName === 'forgot') {
    if (loginV) loginV.classList.add('hidden');
    if (forgotV) forgotV.classList.remove('hidden');
  } else {
    if (forgotV) forgotV.classList.add('hidden');
    if (loginV) loginV.classList.remove('hidden');
  }
}

const openLogin = (why, next) => {
  switchModalView('login');
  const box = $('#loginNotice');
  if (why) {
    $('#loginNoticeText').innerHTML = why + ' আগে লগইন করতে হবে। একাউন্ট না থাকলে <a href="register.php" class="font-bold underline">ফ্রি সাইনআপ</a> করুন।';
    box.classList.remove('hidden');
  } else box.classList.add('hidden');
  $('#redirect').value = next || '';
  $$('.empty,.error,.disable', modal).forEach(x => x.style.display = 'none');
  modal.classList.add('show'); document.body.style.overflow = 'hidden';
  setTimeout(() => $('#email').focus(), 150);
  burger.classList.remove('open'); mnav.classList.remove('open');
};
const closeLogin = () => { modal.classList.remove('show'); document.body.style.overflow = ''; };
document.addEventListener('click', e => { if (e.target.closest('[data-open-login]')) openLogin(); });
$('#closeLogin').onclick = closeLogin;
modal.addEventListener('click', e => { if (e.target === modal) closeLogin(); });
addEventListener('keydown', e => { 
  if (e.key === 'Escape') {
    closeLogin();
    closeApplyHelpModal();
  }
});

// Toggle info banner on "i" button
if ($('#toggleForgotInfoBtn')) {
  $('#toggleForgotInfoBtn').addEventListener('click', () => {
    $('#forgotInfoBanner').classList.toggle('hidden');
  });
}
if ($('#openModalForgotBtn')) {
  $('#openModalForgotBtn').addEventListener('click', () => {
    switchModalView('forgot');
  });
}
if ($('#backToModalLoginBtn')) {
  $('#backToModalLoginBtn').addEventListener('click', () => {
    switchModalView('login');
  });
}

function showModalOtpMsg(text, ok = false) {
  const fb = $('#modalOtpFeedback');
  if (!fb) return;
  fb.classList.remove('hidden', 'bg-rose-50', 'text-rose-700', 'border-rose-200', 'bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
  fb.classList.add('border', ok ? 'bg-emerald-50' : 'bg-rose-50', ok ? 'text-emerald-700' : 'text-rose-700', ok ? 'border-emerald-200' : 'border-rose-200');
  fb.innerHTML = text;
}

if ($('#mSendOtpBtn')) {
  $('#mSendOtpBtn').addEventListener('click', () => {
    const email = ($('#mForgotEmail').value || '').trim();
    if (!email) {
      showModalOtpMsg('আগে রেজিস্টার্ড ইমেইল ঠিকানা দিন।', false);
      return;
    }
    const btn = $('#mSendOtpBtn');
    btn.disabled = true;
    btn.innerText = 'Sending OTP...';
    const fd = new URLSearchParams();
    fd.append('action', 'send_otp');
    fd.append('email', email);

    fetch('otp_password_reset.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: fd.toString()
    })
    .then(r => r.json())
    .then(data => {
      btn.disabled = false;
      btn.innerText = 'Send Email OTP';
      if (data.status === 'ok') {
        $('#modalOtpStep2').classList.remove('hidden');
        showModalOtpMsg(data.message, true);
      } else {
        showModalOtpMsg(data.message || 'OTP পাঠানো যায়নি।', false);
      }
    })
    .catch(() => {
      btn.disabled = false;
      btn.innerText = 'Send Email OTP';
      showModalOtpMsg('সার্ভারে সংযোগ করা যায়নি।', false);
    });
  });
}

if ($('#mVerifyOtpBtn')) {
  $('#mVerifyOtpBtn').addEventListener('click', () => {
    const email = ($('#mForgotEmail').value || '').trim();
    const otp = ($('#mOtpCode').value || '').trim();
    if (!email || !otp) {
      showModalOtpMsg('ইমেইল এবং ৬ ডিজিটের OTP লিখুন।', false);
      return;
    }
    const fd = new URLSearchParams();
    fd.append('action', 'verify_otp');
    fd.append('email', email);
    fd.append('otp', otp);

    fetch('otp_password_reset.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: fd.toString()
    })
    .then(r => r.json())
    .then(data => {
      if (data.status === 'ok') {
        $('#modalOtpStep3').classList.remove('hidden');
        showModalOtpMsg(data.message, true);
      } else {
        showModalOtpMsg(data.message || 'OTP সঠিক নয়।', false);
      }
    })
    .catch(() => showModalOtpMsg('OTP যাচাই করা যায়নি।', false));
  });
}

if ($('#mResetPassBtn')) {
  $('#mResetPassBtn').addEventListener('click', () => {
    const email = ($('#mForgotEmail').value || '').trim();
    const newPass = ($('#mNewPass').value || '').trim();
    const confPass = ($('#mConfPass').value || '').trim();
    if (!newPass || !confPass) {
      showModalOtpMsg('নতুন পাসওয়ার্ড দুটি পূরণ করুন।', false);
      return;
    }
    if (newPass !== confPass) {
      showModalOtpMsg('নতুন পাসওয়ার্ড দুটি মেলেনি!', false);
      return;
    }
    const fd = new URLSearchParams();
    fd.append('action', 'reset_password');
    fd.append('email', email);
    fd.append('new_password', newPass);

    fetch('otp_password_reset.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: fd.toString()
    })
    .then(r => r.json())
    .then(data => {
      if (data.status === 'ok') {
        showModalOtpMsg(data.message, true);
        setTimeout(() => {
          switchModalView('login');
          if ($('#email')) $('#email').value = email;
        }, 1200);
      } else {
        showModalOtpMsg(data.message || 'পাসওয়ার্ড আপডেট করা যায়নি।', false);
      }
    })
    .catch(() => showModalOtpMsg('পাসওয়ার্ড আপডেট ব্যর্থ হয়েছে।', false));
  });
}

const loginForm = $('#loginForm');
if (loginForm) {
  loginForm.addEventListener('submit', function (e) {
    e.preventDefault();
    $$('.empty, .error, .disable', modal).forEach(x => x.style.display = 'none');

    const email = $('#email') ? $('#email').value.trim() : '';
    const password = $('#password') ? $('#password').value.trim() : '';
    const redirect = $('#redirect') ? $('#redirect').value : '';

    if (!email || !password) {
      if ($('.empty', modal)) $('.empty', modal).style.display = 'flex';
      return;
    }

    const formData = new URLSearchParams();
    formData.append('email', email);
    formData.append('password', password);

    fetch('getlogin.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: formData.toString()
    })
    .then(response => response.text())
    .then(data => {
      const res = data.trim();
      if (res === "empty") {
        if ($('.empty', modal)) $('.empty', modal).style.display = 'flex';
      } else if (res === "error") {
        if ($('.error', modal)) $('.error', modal).style.display = 'flex';
      } else if (res === "disable") {
        if ($('.disable', modal)) $('.disable', modal).style.display = 'flex';
      } else if (res === "success_exam") {
        window.location.href = redirect || "exam.php";
      } else if (res === "success_subscription") {
        window.location.href = "subscription.php";
      } else {
        window.location.href = redirect || res || "exam.php";
      }
    })
    .catch(err => {
      console.error('Login Error:', err);
      if ($('.error', modal)) $('.error', modal).style.display = 'flex';
    });
  });
}

const PROTECT = [
  [/exam_history\.php/,        'Exam Records দেখতে'],
  [/exam\.php/,                'পরীক্ষা দিতে'],
  [/profile\.php/,             'প্রোফাইল দেখতে'],
  [/leaderboard\.php/,         'Leaderboard দেখতে'],
  [/subscription\.php|checkout\.php/, 'প্ল্যান নিতে'],
];
document.addEventListener('click', e => {
  const a = e.target.closest('a[href]');
  if (!a) return;
  const h = a.getAttribute('href');
  let why = a.dataset.protect;
  if (!why) { const m = PROTECT.find(([re]) => re.test(h)); if (m) why = m[1]; }
  if (why) { e.preventDefault(); openLogin(why, h); return; }
});
if (/[?&]login=1/.test(location.search)) openLogin('এই পেজ দেখতে');
(function () {
  const VAPID_PUBLIC_KEY = 'YOUR_VAPID_PUBLIC_KEY';
  const popup = $('#pushNotifPopup');
  const allowBtn = $('#allowPushNotifBtn');
  const dismissBtn = $('#dismissPushNotifBtn');
  const closeBtn = $('#closePushNotifPopup');
  const statusText = $('#pushNotifStatusText');

  function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
      outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
  }

  function updateStatus() {
    if (!statusText || !('Notification' in window)) return;
    if (Notification.permission === 'granted') {
      statusText.textContent = 'চালু আছে (Allowed)';
      statusText.className = 'text-emerald-600';
    } else if (Notification.permission === 'denied') {
      statusText.textContent = 'ব্লক করা আছে';
      statusText.className = 'text-rose-600';
    } else {
      statusText.textContent = 'অনুমতি প্রয়োজন';
      statusText.className = 'text-amber-600';
    }
  }

 function openPopup() {
  if (!popup) return;
  updateStatus();
  popup.classList.remove('hidden');
  popup.classList.add('flex', 'show');
}

function closePopup() {
  if (!popup) return;
  popup.classList.remove('flex', 'show');
  popup.classList.add('hidden');
  document.body.style.overflow = 'auto';
  document.documentElement.style.overflow = 'auto';
}

  async function savePushSubscription(reg) {
    if (!('PushManager' in window)) return;
    if (!VAPID_PUBLIC_KEY || VAPID_PUBLIC_KEY.startsWith('YOUR_')) return;

    let sub = await reg.pushManager.getSubscription();
    if (!sub) {
      sub = await reg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY)
      });
    }

    await fetch('save_push_subscription.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(sub.toJSON())
    });
  }

  if (closeBtn) closeBtn.addEventListener('click', closePopup);
  if (dismissBtn) dismissBtn.addEventListener('click', closePopup);
  if (popup) popup.addEventListener('click', e => { if (e.target === popup) closePopup(); });

  if (allowBtn) {
    allowBtn.addEventListener('click', async () => {
      if (!('Notification' in window)) return;

      let reg = null;
      if ('serviceWorker' in navigator) {
        try {
          reg = await navigator.serviceWorker.register('sw.js');
          await navigator.serviceWorker.ready;
        } catch (e) {}
      }

      const permission = await Notification.requestPermission();
      updateStatus();

      if (permission === 'granted') {
        closePopup();
        if (reg) {
          try { await savePushSubscription(reg); } catch (e) {}
        }
        if (reg && reg.showNotification) {
          reg.showNotification('JobSheba নোটিফিকেশন চালু হয়েছে', {
            body: 'নতুন সার্কুলার ও পরীক্ষার আপডেট এখন নোটিফিকেশনে পাবেন।',
            icon: 'img/jobsheba_icon.png',
            badge: 'img/jobsheba_icon.png'
          });
        }
      }
    });
  }

  if ('Notification' in window && Notification.permission === 'default') {
    setTimeout(() => {
      if (Notification.permission === 'default' && !$('#loginModal').classList.contains('show') && !$('#applyHelpModal').classList.contains('show')) {
        openPopup();
      }
    }, 2000);
  }
})();
(function () {
  const VAPID_PUBLIC_KEY = 'BC9BTuvpISGFT24HFBQM0mtZTHb3K8igRm6-YlaESDDoGAYcEeyClbVgvhGX79UvxxnBroLhr3YL8UQo__k1L4A';

  function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
      outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
  }

  async function subscribeVisitorToPush() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;
    if (!VAPID_PUBLIC_KEY || VAPID_PUBLIC_KEY.startsWith('YOUR_')) return;

    const reg = await navigator.serviceWorker.register('sw.js');
    await navigator.serviceWorker.ready;

    let sub = await reg.pushManager.getSubscription();
    if (!sub) {
      sub = await reg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY)
      });
    }

    await fetch('save_push_subscription.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(sub.toJSON())
    });
  }

  const allowBtn = document.getElementById('allowPushNotifBtn');
  if (allowBtn) {
    allowBtn.addEventListener('click', async () => {
      if (!('Notification' in window)) return;
      const permission = await Notification.requestPermission();
      if (permission === 'granted') {
        await subscribeVisitorToPush();
      }
    });
  }
})();
document.body.style.overflow = 'auto';
document.documentElement.style.overflow = 'auto';
</script>
</body>
</html>
