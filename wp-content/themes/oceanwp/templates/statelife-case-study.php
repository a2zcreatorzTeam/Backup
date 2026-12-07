<?php
/*
Template Name: State Life Case Study
*/
get_header();
?>

<!-- Bootstrap CSS -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">

<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<!-- Google Font -->
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    /* ================================================================
   STATE LIFE CASE STUDY — WordPress Template v2
   Font: Plus Jakarta Sans | Brand: A2Z Creatorz
   Light theme | No header/footer | Paste inside WP page
   ================================================================ */

    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    img {
      max-width: 100%;
      display: block;
    }

    .cs {
      font-family: "Plus Jakarta Sans", sans-serif;
      color: #1c2340;
      background: #fff;
      overflow-x: hidden;
      --or: #e8440a;
      --or2: #ff5722;
      --navy: #0d1b3e;
      --navy2: #1a2d5a;
      --blue: #1952d9;
      --bg: #f5f7fc;
      --bg2: #eef1f8;
      --border: #dde3ef;
      --muted: #6b7a99;
      --white: #fff;
      margin-top: -95px;
    }

    /* ── HERO ── */
    .cs-hero {
      background: linear-gradient(118deg, #0d1b3e 0%, #102266 55%, #1a3080 100%);
      padding: 72px 0 0;
      position: relative;
      overflow: hidden;
      min-height: 620px;
    }

    .cs-hero::before {
      content: '';
      position: absolute;
      inset: 0;
      background:
        radial-gradient(ellipse 60% 70% at 70% 50%, rgba(232, 68, 10, .12) 0%, transparent 60%),
        radial-gradient(ellipse 40% 50% at 10% 80%, rgba(25, 82, 217, .18) 0%, transparent 55%);
      pointer-events: none;
    }

    /* dot grid */
    .cs-hero::after {
      content: '';
      position: absolute;
      inset: 0;
      background-image: radial-gradient(rgba(255, 255, 255, .07) 1px, transparent 1px);
      background-size: 32px 32px;
      pointer-events: none;
    }

    .cs-hero-row {
      position: relative;
      z-index: 2;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 48px;
      align-items: center;
      padding-bottom: 60px;
      padding-top: 80px;
    }

    @media(max-width:991px) {
      .cs-hero-row {
        grid-template-columns: 1fr;
        gap: 40px;
      }

      .cs-hero-right {
        display: none;
      }
    }

    /* Breadcrumb pill */
    .cs-crumb {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(255, 255, 255, .09);
      border: 1px solid rgba(255, 255, 255, .15);
      border-radius: 50px;
      padding: 6px 16px;
      font-size: .75rem;
      font-weight: 600;
      color: rgba(255, 255, 255, .65);
      text-decoration: none;
      margin-bottom: 24px;
    }

    .cs-crumb span {
      color: var(--or);
    }

    .cs-hero h1 {
      font-size: clamp(1.9rem, 3.8vw, 5rem);
      font-weight: 800;
      color: #fff;
      line-height: 1.15;
      letter-spacing: -.3px;
      margin-bottom: 18px;
    }

    .cs-hero h1 em {
      font-style: normal;
      color: var(--or);
    }

    .cs-hero-sub {
      font-size: 1.80rem;
      color: rgba(255, 255, 255, .68);
      line-height: 1.8;
      max-width: 500px;
      margin-bottom: 28px;
    }

    /* tags */
    .cs-tags {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 36px;
    }

    .cs-tag {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(255, 255, 255, .08);
      border: 1px solid rgba(255, 255, 255, .14);
      border-radius: 6px;
      padding: 6px 14px;
      font-size: .76rem;
      font-weight: 600;
      color: rgba(255, 255, 255, .8);
    }

    .cs-tag i {
      color: var(--or);
      font-size: .7rem;
    }

    /* CTA buttons */
    .cs-btn-or {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: var(--or);
      color: #fff;
      font-family: "Plus Jakarta Sans", sans-serif;
      font-weight: 700;
      font-size: 1.50rem;
      padding: 13px 28px;
      border-radius: 8px;
      text-decoration: none;
      box-shadow: 0 6px 22px rgba(232, 68, 10, .4);
      transition: all .2s;
    }

    .cs-btn-or:hover {
      background: #d03a07;
      color: #fff;
      transform: translateY(-2px);
    }

    .cs-btn-ghost {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: transparent;
      color: rgba(255, 255, 255, .85);
      font-family: "Plus Jakarta Sans", sans-serif;
      font-weight: 600;
      font-size: 1.50rem;
      padding: 13px 28px;
      border-radius: 8px;
      text-decoration: none;
      border: 1.5px solid rgba(255, 255, 255, .22);
      transition: all .2s;
    }

    .cs-btn-ghost:hover {
      border-color: rgba(255, 255, 255, .5);
      color: #fff;
    }

    /* Hero right: phone mockup composite */
    .cs-hero-right {
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 500px;
    }

    .phone-wrap {
      position: relative;
      width: 220px;
    }

    .phone-frame {
      width: 250px;
      border-radius: 32px;
      overflow: hidden;
      border: 8px solid rgba(255, 255, 255, .18);
      box-shadow: 0 30px 80px rgba(0, 0, 0, .45);
      position: relative;
      z-index: 3;
    }

    .phone-frame img {
      width: 100%;
      display: block;
    }

    /* second phone offset */
    .phone-frame-2 {
      position: absolute;
      right: -170px;
      top: 40px;
      width: 200px;
      border-radius: 26px;
      overflow: hidden;
      border: 7px solid rgba(255, 255, 255, .13);
      box-shadow: 0 20px 60px rgba(0, 0, 0, .4);
      z-index: 2;
    }

    .phone-frame-2 img {
      width: 100%;
      display: block;
    }

    /* floating badge */
    .hero-badge {
      position: absolute;
      left: -60px;
      bottom: 80px;
      background: #fff;
      border-radius: 14px;
      padding: 14px 18px;
      box-shadow: 0 12px 40px rgba(0, 0, 0, .25);
      z-index: 4;
      min-width: 150px;
    }

    .hero-badge .hb-num {
      font-size: 1.5rem;
      font-weight: 800;
      color: var(--navy);
      line-height: 1;
    }

    .hero-badge .hb-num span {
      color: var(--or);
    }

    .hero-badge .hb-lbl {
      font-size: .72rem;
      font-weight: 600;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: .8px;
      margin-top: 3px;
    }

    .hero-badge-2 {
      position: absolute;
      right: -40px;
      top: 60px;
      background: #fff;
      border-radius: 14px;
      padding: 12px 16px;
      box-shadow: 0 10px 32px rgba(0, 0, 0, .2);
      z-index: 5;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .hb2-icon {
      width: 38px;
      height: 38px;
      border-radius: 10px;
      background: rgba(232, 68, 10, .1);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: .95rem;
      color: var(--or);
      flex-shrink: 0;
    }

    .hb2-text .t {
      font-size: .8rem;
      font-weight: 700;
      color: var(--navy);
    }

    .hb2-text .s {
      font-size: .7rem;
      color: var(--muted);
    }

    /* Stats strip */
    .cs-stats-strip {
      position: relative;
      z-index: 2;
      background: rgba(255, 255, 255, .06);
      border-top: 1px solid rgba(255, 255, 255, .1);
    }

    .cs-stats-strip .inner {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
    }

    @media(max-width:767px) {
      .cs-stats-strip .inner {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .cs-stat {
      padding: 22px 20px;
      text-align: center;
      border-right: 1px solid rgba(255, 255, 255, .1);
    }

    .cs-stat:last-child {
      border-right: none;
    }

    .cs-stat .sn {
      font-size: 3.8rem;
      font-weight: 800;
      color: #fff;
      line-height: 1;
      display: block;
    }

    .cs-stat .sn em {
      font-style: normal;
      color: var(--or);
    }

    .cs-stat .sl {
      font-size: 1.50rem;
      font-weight: 600;
      color: rgba(255, 255, 255, .45);
      text-transform: uppercase;
      letter-spacing: .8px;
      margin-top: 5px;
      display: block;
    }

    /* ── COMMON SECTION ── */
    .s {
      padding: 88px 0;
    }

    .s-sm {
      padding: 64px 0;
    }

    .s-gray {
      background: var(--bg);
    }

    .s-white {
      background: #fff;
    }

    .eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 1.5rem;
      font-weight: 800;
      letter-spacing: 2.2px;
      text-transform: uppercase;
      color: var(--or);
      margin-bottom: 12px;
    }

    .eyebrow::before {
      content: '';
      width: 18px;
      height: 2px;
      background: var(--or);
    }

    .sec-title {
      font-size: clamp(1.55rem, 2.8vw, 4.1rem);
      font-weight: 800;
      color: #1c2340;
      line-height: 1.2;
      letter-spacing: -.2px;
    }

    .sec-desc {
      font-size: 1.75rem;
      color: var(--muted);
      line-height: 1.85;
      max-width: 520px;
    }

    .ul-or {
      position: relative;
      display: inline;
      background: linear-gradient(0deg, rgba(232, 68, 10, .18) 35%, transparent 35%);
      padding-bottom: 2px;
    }

    /* ── OVERVIEW CARDS ── */
    .ov-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 28px 24px;
      height: 100%;
      transition: all .3s;
      position: relative;
      overflow: hidden;
    }

    .ov-card::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: var(--or);
      transform: scaleX(0);
      transform-origin: left;
      transition: transform .3s;
    }

    .ov-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 16px 48px rgba(0, 0, 0, .09);
      border-color: rgba(232, 68, 10, .3);
    }

    .ov-card:hover::after {
      transform: scaleX(1);
    }

    .ov-ico {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      background: rgba(232, 68, 10, .1);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.15rem;
      color: var(--or);
      margin-bottom: 16px;
    }

    .ov-card h4 {
      font-size: 1.97rem;
      font-weight: 700;
      margin-bottom: 8px;
    }

    .ov-card p {
      font-size: 1.35rem;
      color: var(--muted);
      line-height: 1.7;
    }

    /* ── FEATURE CARDS (numbered) ── */
    .feat-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
    }

    @media(max-width:991px) {
      .feat-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media(max-width:575px) {
      .feat-grid {
        grid-template-columns: 1fr;
      }
    }

    .feat-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 26px 22px;
      position: relative;
      overflow: hidden;
      transition: all .3s;
    }

    .feat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 14px 40px rgba(0, 0, 0, .08);
      border-color: rgba(232, 68, 10, .3);
    }

    .fn {
      position: absolute;
      top: 14px;
      right: 18px;
      font-size: 7.2rem;
      font-weight: 800;
      color: rgba(232, 68, 10, .06);
      line-height: 1;
    }

    .fi {
      width: 42px;
      height: 42px;
      border-radius: 10px;
      background: rgba(232, 68, 10, .1);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.95rem;
      color: var(--or);
      margin-bottom: 14px;
    }

    .feat-card h5 {
      font-size: 1.93rem;
      font-weight: 700;
      margin-bottom: 7px;
    }

    .feat-card p {
      font-size: 1.35rem;
      color: var(--muted);
      line-height: 1.65;
    }

    /* ── IMAGE with overlapping badge ── */
    .img-block {
      position: relative;
      border-radius: 20px;
      overflow: hidden;
    }

    .img-block img {
      width: 100%;
      border-radius: 20px;
      display: block;
    }

    .img-badge {
      position: absolute;
      bottom: 20px;
      left: 20px;
      background: #fff;
      border-radius: 12px;
      padding: 12px 18px;
      box-shadow: 0 8px 28px rgba(0, 0, 0, .15);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .img-badge-icon {
      width: 36px;
      height: 36px;
      border-radius: 9px;
      background: rgba(232, 68, 10, .12);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: .9rem;
      color: var(--or);
    }

    .img-badge-text .t {
      font-size: .85rem;
      font-weight: 700;
      color: #1c2340;
    }

    .img-badge-text .s {
      font-size: .72rem;
      color: var(--muted);
    }

    /* ── AGENT PORTAL (dark block) ── */
    .dark-block {
      background: linear-gradient(135deg, #0d1b3e 0%, #162755 100%);
      border-radius: 22px;
      padding: 44px 40px;
      position: relative;
      overflow: hidden;
      color: #fff;
      height: 100%;
    }

    .dark-block::before {
      content: '';
      position: absolute;
      top: -80px;
      right: -80px;
      width: 280px;
      height: 280px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(232, 68, 10, .15) 0%, transparent 70%);
    }

    .dark-block::after {
      content: '';
      position: absolute;
      bottom: -60px;
      left: -40px;
      width: 200px;
      height: 200px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(25, 82, 217, .15) 0%, transparent 70%);
    }

    .dark-inner {
      position: relative;
      z-index: 2;
    }

    .agent-list {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .agent-list li {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 12px 0;
      border-bottom: 1px solid rgba(255, 255, 255, .08);
      font-size: 1.50rem;
      color: rgba(255, 255, 255, .75);
      line-height: 1.65;
    }

    .agent-list li:last-child {
      border-bottom: none;
    }

    .agent-list li .tick {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      background: rgba(232, 68, 10, .22);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.6rem;
      color: var(--or);
      flex-shrink: 0;
      margin-top: 2px;
    }

    .agent-list li strong {
      color: #fff;
      font-weight: 600;
    }

    /* ── TECH GRID ── */
    .tech-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 24px 20px;
      height: 100%;
      transition: all .3s;
    }

    .tech-card:hover {
      border-color: var(--or);
      box-shadow: 0 8px 28px rgba(232, 68, 10, .1);
    }

    .tech-ico {
      width: 46px;
      height: 46px;
      border-radius: 10px;
      background: #f15a2238;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.15rem;
      color: var(--or);
      margin-bottom: 14px;
    }

    .tech-card h5 {
      font-size: 1.9rem;
      font-weight: 700;
      margin-bottom: 7px;
    }

    .tech-card p {
      font-size: 1.50rem;
      color: var(--muted);
      line-height: 1.6;
    }

    /* ── CHIP TAGS ── */
    .chip {
      display: inline-block;
      padding: 5px 13px;
      border-radius: 50px;
      border: 1px solid var(--border);
      background: var(--bg2);
      font-size: .76rem;
      font-weight: 600;
      color: #2a3a6e;
      margin: 4px 3px 4px 0;
      transition: all .2s;
      cursor: default;
    }

    .chip:hover {
      background: rgba(232, 68, 10, .1);
      border-color: rgba(232, 68, 10, .3);
      color: var(--or);
    }

    /* ── RESULTS STRIP ── */
    .results-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      border: 1px solid var(--border);
      border-radius: 20px;
      overflow: hidden;
    }

    @media(max-width:767px) {
      .results-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .r-cell {
      padding: 36px 20px;
      text-align: center;
      border-right: 1px solid var(--border);
      background: #fff;
      transition: background .3s;
    }

    .r-cell:last-child {
      border-right: none;
    }

    .r-cell:hover {
      background: rgba(232, 68, 10, .04);
    }

    .r-num {
      font-size: clamp(1.9rem, 2.5vw, 4.5rem);
      font-weight: 800;
      color: #1c2340;
      display: block;
      line-height: 1;
    }

    .r-num em {
      font-style: normal;
      color: var(--or);
    }

    .r-label {
      font-size: 1.7rem;
      font-weight: 700;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: .9px;
      margin-top: 8px;
      display: block;
    }

    .r-desc {
      font-size: 1.3rem;
      color: var(--muted);
      line-height: 1.6;
      margin-top: 6px;
    }

    /* ── PROCESS TIMELINE ── */
    .timeline {
      position: relative;
      padding-left: 32px;
    }

    .timeline::before {
      content: '';
      position: absolute;
      left: 10px;
      top: 8px;
      bottom: 8px;
      width: 2px;
      background: var(--border);
    }

    .tl-item {
      position: relative;
      padding: 0 0 32px 28px;
    }

    .tl-item:last-child {
      padding-bottom: 0;
    }

    .tl-dot {
      position: absolute;
      left: -32px;
      top: 4px;
      width: 22px;
      height: 22px;
      border-radius: 50%;
      background: var(--or);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: .6rem;
      font-weight: 800;
      color: #fff;
      z-index: 1;
      box-shadow: 0 0 0 4px rgba(232, 68, 10, .15);
    }

    .tl-item h5 {
      font-size: .93rem;
      font-weight: 700;
      margin-bottom: 6px;
    }

    .tl-item p {
      font-size: .84rem;
      color: var(--muted);
      line-height: 1.65;
    }

    /* ── CTA ── */
    .cs-cta-block {
      background: linear-gradient(135deg, #0d1b3e 0%, #102266 100%);
      border-radius: 24px;
      padding: 68px 48px;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .cs-cta-block::before {
      content: '';
      position: absolute;
      inset: 0;
      background: radial-gradient(ellipse 70% 60% at 50% 0%, rgba(232, 68, 10, .18) 0%, transparent 55%);
    }

    .cta-inner {
      position: relative;
      z-index: 2;
    }

    .cs-cta-block h2 {
      font-size: clamp(1.55rem, 2.8vw, 4.1rem);
      font-weight: 800;
      color: #fff;
      margin-bottom: 14px;
    }

    .cs-cta-block p {
      color: rgba(255, 255, 255, .62);
      font-size: 1.60rem;
      max-width: 440px;
      margin: 0 auto 32px;
      line-height: 1.8;
    }

    /* ── PORTFOLIO STYLE IMAGE CARDS ── */
    .port-card {
      border-radius: 16px;
      overflow: hidden;
      border: 1px solid var(--border);
      background: #fff;
      transition: all .3s;
    }

    .port-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 16px 48px rgba(0, 0, 0, .1);
    }

    .port-card img {
      width: 100%;
      height: 200px;
      object-fit: cover;
      display: block;
    }

    .port-card .pc-body {
      padding: 18px;
    }

    .port-card .pc-tag {
      display: inline-block;
      background: rgba(232, 68, 10, .1);
      color: var(--or);
      font-size: .7rem;
      font-weight: 700;
      letter-spacing: .8px;
      text-transform: uppercase;
      border-radius: 5px;
      padding: 4px 10px;
      margin-bottom: 10px;
    }

    .port-card h5 {
      font-size: .93rem;
      font-weight: 700;
      margin-bottom: 6px;
    }

    .port-card p {
      font-size: .82rem;
      color: var(--muted);
      line-height: 1.6;
    }

    /* ── SCOPE TABLE ── */
    .scope-row {
      display: flex;
      align-items: flex-start;
      gap: 16px;
      padding: 16px 0;
      border-bottom: 1px solid var(--border);
    }

    .scope-row:last-child {
      border-bottom: none;
    }

    .scope-ico {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: rgba(232, 68, 10, .1);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: .95rem;
      color: var(--or);
      flex-shrink: 0;
      margin-top: 2px;
    }

    .scope-row h5 {
      font-size: .9rem;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .scope-row p {
      font-size: .83rem;
      color: var(--muted);
      line-height: 1.6;
      margin: 0;
    }

    /* ── DARK CHIPS (inside dark block) ── */
    .chip-dark {
      display: inline-block;
      padding: 5px 13px;
      border-radius: 50px;
      border: 1px solid rgba(255, 255, 255, .12);
      background: rgba(255, 255, 255, .07);
      font-size: 1.40rem;
      font-weight: 600;
      color: rgba(255, 255, 255, .7);
      margin: 4px 3px 4px 0;
    }

    /* ── ANIMATIONS ── */
    .fu {
      opacity: 0;
      transform: translateY(26px);
      transition: opacity .65s ease, transform .65s ease;
    }

    .fu.on {
      opacity: 1;
      transform: translateY(0);
    }

    .d1 {
      transition-delay: .07s;
    }

    .d2 {
      transition-delay: .14s;
    }

    .d3 {
      transition-delay: .21s;
    }

    .d4 {
      transition-delay: .28s;
    }

    /* ── DUMMY IMAGE STYLES (placeholder backgrounds) ── */
    .img-placeholder {
      background: linear-gradient(135deg, #e8f0fe 0%, #d4e0fa 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-direction: column;
      gap: 8px;
      color: #3b5bdb;
      font-size: .78rem;
      font-weight: 600;
    }

    .img-placeholder i {
      font-size: 2rem;
      opacity: .4;
    }
  </style>
  
  <div class="cs">

    <!-- ════════════════════════════════════════════
     HERO SECTION
════════════════════════════════════════════ -->
    <section class="cs-hero">
      <div class="container">
        <div class="cs-hero-row">

          <!-- LEFT -->
          <div class="fu">
            

            <h1>
              <em>Enterprise App</em> —<br>
              Setting New Standards<br>
              in Digital Innovation
            </h1>
            <p class="cs-hero-sub">A complete digital transformation spanning mobile apps, web portals, agent
              management, digital policy purchase, real estate — all in one unified enterprise ecosystem.</p>

            

            <div class="d-flex gap-3 flex-wrap">
              <a href="#results" class="cs-btn-or"><i class="fa-solid fa-chart-line fa-sm"></i> View Results</a>
              <a href="#contact" class="cs-btn-ghost"><i class="fa-solid fa-paper-plane fa-sm"></i> Start a Project</a>
            </div>
          </div>

          <!-- RIGHT — Phone mockups -->
          <div class="cs-hero-right fu d1">
            <div class="phone-wrap">
              <!-- Main phone -->
              <div class="phone-frame">
                <!-- Replace src with real screenshot -->
                <img src="https://a2zcreatorz.com/wp-content/uploads/2026/05/case-statelife-1.png" alt="State Life Customer App" />
              </div>
              <!-- Second phone -->
              <div class="phone-frame-2">
                <img src="https://a2zcreatorz.com/wp-content/uploads/2026/05/case-statelife-2.png" alt="State Life Agent Portal" />
              </div>
              
              
            </div>
          </div>

        </div>
      </div>

      <!-- Stats Strip -->
      <div class="cs-stats-strip">
        <div class="container">
          <div class="inner">
            <div class="cs-stat">
              <span class="sn">19.9<em>K+</em></span>
              <span class="sl">Customer App Downloads</span>
            </div>
            <div class="cs-stat">
              <span class="sn">3.91<em>K+</em></span>
              <span class="sl">Agent Portal Downloads</span>
            </div>
            <div class="cs-stat">
              <span class="sn">16<em>K+</em></span>
              <span class="sl">Tickets Resolved</span>
            </div>
            <div class="cs-stat">
              <span class="sn">4<em>+</em></span>
              <span class="sl">Portals Delivered</span>
            </div>
          </div>
        </div>
      </div>
    </section>


    <!-- ════════════════════════════════════════════
     PROJECT OVERVIEW
════════════════════════════════════════════ -->
    <section class="s s-gray">
      <div class="container">
        <div class="row align-items-center g-5 mb-5">
          <div class="col-lg-5 fu">
            <div class="eyebrow">Project Overview</div>
            <h2 class="sec-title mb-3">One Platform.<br><span class="ul-or">Complete Coverage.</span></h2>
            <p class="sec-desc">A2Z Creatorz built a cohesive enterprise ecosystem for State Life — every module from
              customer apps to admin backends working in perfect alignment across iOS, Android, and web.</p>
          </div>
          <div class="col-lg-6 offset-lg-1 fu d1">
            <!-- Overview image -->
            <div class="img-block" style="border-radius:20px;overflow:hidden;height:300px;">
              <img src="https://a2zcreatorz.com/wp-content/uploads/2026/05/casestudy-statelife-imgg.png"
                alt="State Life Web Portal" style="width:100%;height:100%;object-fit:cover;" />
              
            </div>
          </div>
        </div>

        <div class="row g-4">
          <div class="col-sm-6 col-lg-3 fu">
            <div class="ov-card">
              <div class="ov-ico"><i class="fa-solid fa-mobile-screen-button"></i></div>
              <h4>Mobile First</h4>
              <p>Built for iOS and Android with React Native — security, performance, and scalability on every device.
              </p>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 fu d1">
            <div class="ov-card">
              <div class="ov-ico"><i class="fa-solid fa-arrows-rotate"></i></div>
              <h4>Portal Alignment</h4>
              <p>Every mobile feature consistently mirrored on web portals for a truly unified user experience.</p>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 fu d2">
            <div class="ov-card">
              <div class="ov-ico"><i class="fa-solid fa-shield-halved"></i></div>
              <h4>Enterprise Security</h4>
              <p>SSL/TLS, OTP login, and Oracle DB integration protect millions of policyholder records.</p>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 fu d3">
            <div class="ov-card">
              <div class="ov-ico"><i class="fa-solid fa-layer-group"></i></div>
              <h4>Scalable Architecture</h4>
              <p>Modular API-first design scales across regions, zones, and departments — thousands of policies
                simultaneously.</p>
            </div>
          </div>
        </div>
      </div>
    </section>


    <!-- ════════════════════════════════════════════
     CORE FUNCTIONALITIES
════════════════════════════════════════════ -->
    <section class="s s-white">
      <div class="container">
        <div class="row align-items-center g-5 mb-5">
          <div class="col-lg-5 fu">
            <div class="eyebrow">Customer App</div>
            <h2 class="sec-title mb-3">Core <span class="ul-or">Functionalities</span></h2>
            <p class="sec-desc">Built around real policyholder needs — seamless access, full visibility, and complete
              control at their fingertips.</p>
          </div>
          <div class="col-lg-6 offset-lg-1 fu d1">
            <!-- App screens image -->
            <div style="border-radius:16px;overflow:hidden;">
              <img src="https://a2zcreatorz.com/wp-content/uploads/2026/05/statelife-aappp2.webp" alt="App screens"
                style="width:100%;height:100%;object-fit:cover;" />
            </div>
          </div>
        </div>

        <div class="feat-grid">
          <div class="feat-card fu"><span class="fn">01</span>
            <div class="fi"><i class="fa-solid fa-lock"></i></div>
            <h5>Secure Authentication</h5>
            <p>Email and OTP-based login ensures only verified users access sensitive policy and payment data.</p>
          </div>
          <div class="feat-card fu d1"><span class="fn">02</span>
            <div class="fi"><i class="fa-solid fa-file-contract"></i></div>
            <h5>Policy Listings & Details</h5>
            <p>All policies by type — with expiry alerts, renewal reminders, coverage details, premium history, and
              personal data.</p>
          </div>
          <div class="feat-card fu d2"><span class="fn">03</span>
            <div class="fi"><i class="fa-solid fa-cart-shopping"></i></div>
            <h5>Digital Policy Purchase</h5>
            <p>Browse, compare, and instantly buy health and life insurance digitally — with nominee designation for
              life plans.</p>
          </div>
          <div class="feat-card fu"><span class="fn">04</span>
            <div class="fi"><i class="fa-solid fa-file-arrow-down"></i></div>
            <h5>Document Access</h5>
            <p>View, download, and access all policy and claim documents at any time, directly from the app.</p>
          </div>
          <div class="feat-card fu d1"><span class="fn">05</span>
            <div class="fi"><i class="fa-solid fa-headset"></i></div>
            <h5>Complaint & Status Tracking</h5>
            <p>Register complaints with attachments, track real-time status (pending → in process → closed), monitor
              full journey.</p>
          </div>
          <div class="feat-card fu d2"><span class="fn">06</span>
            <div class="fi"><i class="fa-solid fa-bell"></i></div>
            <h5>Smart Notifications</h5>
            <p>Renewal reminders, payment confirmations, claim and complaint updates via push, in-app, and email.</p>
          </div>
        </div>
      </div>
    </section>


    <!-- ════════════════════════════════════════════
     APP INTERFACE SCREENSHOTS
════════════════════════════════════════════ -->
    <section class="s-sm s-gray">
      <div class="container">
        <div class="text-center mb-4 fu">
          <div class="eyebrow" style="justify-content:center;">App Interface</div>
          <h2 class="sec-title">Visual <span class="ul-or">Preview</span></h2>
        </div>
        <div class="row g-3">
          <div class="col-12">
            <div style="border-radius:14px;overflow:hidden;border:1px solid var(--border);">
              <img src="https://a2zcreatorz.com/wp-content/uploads/2026/05/statelife-aappp.png" alt="Login Screen"
                style="width:100%;height:100%;object-fit:cover;" />
            </div>
          </div>

        </div>
      </div>
    </section>


    <!-- ════════════════════════════════════════════
     AGENT PORTAL
════════════════════════════════════════════ -->
    <section class="s s-white">
      <div class="container">
        <div class="row mb-4">
          <div class="col-lg-6 fu">
            <div class="eyebrow">SLIC Agent Pro</div>
            <h2 class="sec-title mb-3">The Agent Portal —<br><span class="ul-or">Built for Performance</span></h2>
            <p class="sec-desc">A secure platform for agents, sales representatives, and managers — full visibility into
              policies, commissions, and team structures in real time.</p>
          </div>
        </div>

        <div class="row g-4 align-items-stretch">
          <!-- Dark feature block -->
          <div class="col-lg-7 fu">
            <div class="dark-block h-100">
              <div class="dark-inner">
                <p
                  style="font-size:1.68rem;font-weight:800;letter-spacing:2px;text-transform:uppercase;color:var(--or);margin-bottom:20px;">
                  Agent Core Capabilities</p>
                <ul class="agent-list">
                  <li><span class="tick"><i class="fa-solid fa-check fa-2xs"></i></span>
                    <div><strong>Subordinate Agent Management</strong> — View, search and filter agents; access their
                      policy lists and commission stats.</div>
                  </li>
                  <li><span class="tick"><i class="fa-solid fa-check fa-2xs"></i></span>
                    <div><strong>Policy Management</strong> — Full policy lists, categories, status, premium due dates,
                      and complete client information.</div>
                  </li>
                  <li><span class="tick"><i class="fa-solid fa-check fa-2xs"></i></span>
                    <div><strong>Due Date Notifications</strong> — Automated alerts for policies nearing premium
                      deadlines — timely client follow-ups.</div>
                  </li>
                  <li><span class="tick"><i class="fa-solid fa-check fa-2xs"></i></span>
                    <div><strong>Commission Statistics</strong> — Monthly and YTD breakdowns with downloadable reports
                      for transparent earnings tracking.</div>
                  </li>
                  <li><span class="tick"><i class="fa-solid fa-check fa-2xs"></i></span>
                    <div><strong>Personal Policy List</strong> — Agents view their own policies, premium schedules,
                      maturity details, and status.</div>
                  </li>
                  <li><span class="tick"><i class="fa-solid fa-check fa-2xs"></i></span>
                    <div><strong>Secure Account Management</strong> — Password changes, secure sessions, and safe logout
                      protecting all data.</div>
                  </li>
                </ul>
                <div style="margin-top:24px;">
                  <span class="chip-dark"><i class="fa-solid fa-bell fa-xs me-1"></i>Policy Alerts</span>
                  <span class="chip-dark"><i class="fa-solid fa-coins fa-xs me-1"></i>Commission Updates</span>
                  <span class="chip-dark"><i class="fa-solid fa-sitemap fa-xs me-1"></i>Hierarchy Changes</span>
                  <span class="chip-dark"><i class="fa-solid fa-bullhorn fa-xs me-1"></i>Announcements</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Right: image + stat cards -->
          <div class="col-lg-5 fu d1">
            <div class="d-flex flex-column gap-3 h-100">
              <!-- Agent portal screenshot -->
              <div style="border-radius:14px;overflow:hidden;flex:1;min-height:200px;">
                <img src="https://a2zcreatorz.com/wp-content/uploads/2026/05/agebt-portal-statelife-img.png" alt="Agent Portal"
                  style="width:100%;height:100%;object-fit:cover;" />
              </div>
              <!-- Stat boxes -->
              <div class="row g-3">
                <div class="col-4">
                  <div
                    style="background:var(--bg);border:1px solid var(--border);border-radius:12px;padding:16px;text-align:center;">
                    <div style="font-size:2.4rem;font-weight:800;color:#1c2340;">3.91<span
                        style="color:var(--or);">K+</span></div>
                    <div
                      style="font-size:1.30rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.7px;margin-top:3px;">
                      Downloads</div>
                  </div>
                </div>
                <div class="col-4">
                  <div style="background:var(--or);border-radius:12px;padding:16px;text-align:center;">
                    <div style="font-size:2.4rem;font-weight:800;color:#fff;">5</div>
                    <div
                      style="font-size:1.30rem;font-weight:600;color:rgba(255,255,255,.7);text-transform:uppercase;letter-spacing:.7px;margin-top:3px;">
                      Modules</div>
                  </div>
                </div>
                <div class="col-4">
                  <div style="background:var(--navy);border-radius:12px;padding:16px;text-align:center;">
                    <div style="font-size:2.4rem;font-weight:800;color:#fff;">360<span style="color:var(--or);">°</span>
                    </div>
                    <div
                      style="font-size:1.30rem;font-weight:600;color:rgba(255,255,255,.5);text-transform:uppercase;letter-spacing:.7px;margin-top:3px;">
                      Visibility</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>


    <!-- ════════════════════════════════════════════
     DIGITAL POLICIES + COMPLAINT DASHBOARD
════════════════════════════════════════════ -->
    


    <!-- ════════════════════════════════════════════
     BACKEND & CMS
════════════════════════════════════════════ -->
   


    <!-- ════════════════════════════════════════════
     TECH STACK
════════════════════════════════════════════ -->
    <section class="s s-gray">
      <div class="container">
        <div class="text-center mb-5 fu">
          <div class="eyebrow" style="justify-content:center;">Technology Stack</div>
          <h2 class="sec-title">Modern, Secure &<br><span class="ul-or">Scalable Technologies</span></h2>
          <p class="sec-desc mx-auto mt-3">Every layer chosen for long-term performance, security, and maintainability
            across all platforms.</p>
        </div>
        <div class="row g-4">
          <div class="col-sm-6 col-lg-4 fu">
            <div class="tech-card">
              <div class="tech-ico"><i class="fa-brands fa-react"></i></div>
              <h5>Mobile Application</h5>
              <p>React Native with Hermes Engine, React Navigation, Reanimated & Gesture Handler — fluid native
                experience on iOS and Android.</p>
            </div>
          </div>
          <div class="col-sm-6 col-lg-4 fu d1">
            <div class="tech-card">
              <div class="tech-ico"><i class="fa-brands fa-laravel"></i></div>
              <h5>Web Application</h5>
              <p>Laravel PHP with Bootstrap — robust server-side logic and responsive UI across all web portals.</p>
            </div>
          </div>
          <div class="col-sm-6 col-lg-4 fu d2">
            <div class="tech-card">
              <div class="tech-ico"><i class="fa-brands fa-google"></i></div>
              <h5>Push Notifications</h5>
              <p>Firebase Cloud Messaging (FCM) for reliable, real-time push notifications to all customers and agents
                globally.</p>
            </div>
          </div>
          <div class="col-sm-6 col-lg-4 fu">
            <div class="tech-card">
              <div class="tech-ico"><i class="fa-solid fa-credit-card"></i></div>
              <h5>Payment Gateway</h5>
              <p>Etisalat Payment Gateway (EPG) for secure, frictionless premium and policy payments inside the app.</p>
            </div>
          </div>
          <div class="col-sm-6 col-lg-4 fu d1">
            <div class="tech-card">
              <div class="tech-ico"><i class="fa-solid fa-lock"></i></div>
              <h5>Security</h5>
              <p>SSL/TLS enforcement, OTP authentication, encrypted sessions, and Oracle DB access controls site-wide.
              </p>
            </div>
          </div>
          <div class="col-sm-6 col-lg-4 fu d2">
            <div class="tech-card">
              <div class="tech-ico"><i class="fa-solid fa-server"></i></div>
              <h5>Oracle Database</h5>
              <p>Enterprise Oracle DB managing millions of policy records, agent hierarchies, zones, and complaint data
                reliably.</p>
            </div>
          </div>
        </div>
      </div>
    </section>


    <!-- ════════════════════════════════════════════
     RESULTS
════════════════════════════════════════════ -->
    <section class="s s-white" id="results">
      <div class="container">
        <div class="text-center mb-5 fu">
          <div class="eyebrow" style="justify-content:center;">Outcomes & Impact</div>
          <h2 class="sec-title">Results That <span class="ul-or">Speak for Themselves</span></h2>
        </div>
        <div class="results-grid fu">
          <div class="r-cell">
            <span class="r-num">19.9<em>K+</em></span>
            <span class="r-label">App Downloads</span>
            <div class="r-desc">Rapid nationwide adoption of the customer mobile app.</div>
          </div>
          <div class="r-cell">
            <span class="r-num">3.91<em>K+</em></span>
            <span class="r-label">Agent Downloads</span>
            <div class="r-desc">Field agents empowered with real-time digital tools.</div>
          </div>
          <div class="r-cell">
            <span class="r-num">16<em>K+</em></span>
            <span class="r-label">Tickets Resolved</span>
            <div class="r-desc">Out of 16,302 total — near-complete resolution rate.</div>
          </div>
          <div class="r-cell">
            <span class="r-num">4<em>+</em></span>
            <span class="r-label">Portals Delivered</span>
            <div class="r-desc">Customer, Agent, Real Estate & E-Pay in one ecosystem.</div>
          </div>
        </div>
      </div>
    </section>


    <!-- ════════════════════════════════════════════
     CTA
════════════════════════════════════════════ -->
    <section class="s-sm s-gray" id="contact">
      <div class="container">
        <div class="cs-cta-block fu">
          <div class="cta-inner">
            <div class="eyebrow" style="justify-content:center;">Start Your Project</div>
            <h2>Ready to Build Something This Powerful?</h2>
            <p>Let's transform your vision into a high-performance digital product. A2Z Creatorz delivers
              enterprise-grade mobile and web solutions — from concept to launch.</p>
            <div class="d-flex gap-3 justify-content-center flex-wrap">
              <a href="/contactus" class="cs-btn-or"><i class="fa-solid fa-paper-plane fa-sm"></i> Get a Free Quote</a>
              <a href="/website-portfolio" class="cs-btn-ghost"><i class="fa-solid fa-folder-open fa-sm"></i> View More Work</a>
            </div>
          </div>
        </div>
      </div>
    </section>


  </div><!-- /.cs -->

  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
  <script>
    (function () {
      var io = new IntersectionObserver(function (e) {
        e.forEach(function (x) {
          if (x.isIntersecting) { x.target.classList.add('on'); io.unobserve(x.target); }
        });
      }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });
      document.querySelectorAll('.fu').forEach(function (el) { io.observe(el); });
    })();
  </script>
  
  <?php get_footer(); ?>