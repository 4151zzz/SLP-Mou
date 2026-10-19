<?php
declare(strict_types=1);

/**
 * High-quality vector SVGs for official Thai government & school emblems
 */

function get_garuda_svg(int $width = 65, int $height = 65): string
{
    // Official Thai Garuda Silhouette / Vector Emblem
    return <<<SVG
<svg width="{$width}" height="{$height}" viewBox="0 0 100 100" fill="#991B1B" xmlns="http://www.w3.org/2000/svg">
  <path d="M50 8 C48 13 46 18 43 22 C40 20 37 19 33 19 C31 22 30 25 32 29 C28 29 25 31 22 34 C25 36 29 36 32 35 C28 40 23 45 17 48 C20 49 24 49 28 48 C22 55 15 62 8 67 C14 67 20 65 26 62 C21 68 15 76 10 82 C17 80 24 76 30 71 C27 78 24 85 22 93 C27 89 33 84 37 78 C37 84 38 90 39 96 C42 91 46 85 48 79 C49 84 50 89 50 94 C50 89 51 84 52 79 C54 85 58 91 61 96 C62 90 63 84 63 78 C67 84 73 89 78 93 C76 85 73 78 70 71 C76 76 83 80 90 82 C85 76 79 68 74 62 C80 65 86 67 92 67 C85 62 78 55 72 48 C76 49 80 49 83 48 C77 45 72 40 68 35 C71 36 75 36 78 34 C75 31 72 29 68 29 C70 25 69 22 67 19 C63 19 60 20 57 22 C54 18 52 13 50 8 Z"/>
  <circle cx="50" cy="27" r="6" fill="#FDE047"/>
  <path d="M46 33 Q50 37 54 33 Q56 42 50 48 Q44 42 46 33 Z" fill="#B91C1C"/>
</svg>
SVG;
}

function get_school_logo_svg(int $width = 65, int $height = 65): string
{
    // School Emblem for โรงเรียนสระหลวงพิทยาคม (เจดีย์บัวทอง รัศมีเปล่งประกาย สระหลวง)
    return <<<SVG
<svg width="{$width}" height="{$height}" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
  <defs>
    <radialGradient id="sunGlow" cx="50%" cy="50%" r="50%">
      <stop offset="0%" stop-color="#FEF08A"/>
      <stop offset="100%" stop-color="#EAB308"/>
    </radialGradient>
  </defs>
  <!-- Aura Rays -->
  <g stroke="#F59E0B" stroke-width="1.5" opacity="0.8">
    <line x1="60" y1="12" x2="60" y2="4"/>
    <line x1="72" y1="15" x2="78" y2="9"/>
    <line x1="82" y1="23" x2="90" y2="18"/>
    <line x1="88" y1="34" x2="97" y2="31"/>
    <line x1="48" y1="15" x2="42" y2="9"/>
    <line x1="38" y1="23" x2="30" y2="18"/>
    <line x1="32" y1="34" x2="23" y2="31"/>
  </g>
  <!-- Aura Disc -->
  <circle cx="60" cy="38" r="22" fill="url(#sunGlow)" opacity="0.65"/>
  <!-- Chedi Stupa -->
  <path d="M60 14 L62 26 L65 34 L67 44 L70 54 L74 64 L76 72 L44 72 L46 64 L50 54 L53 44 L55 34 L58 26 Z" fill="#D97706" stroke="#92400E" stroke-width="1.5"/>
  <ellipse cx="60" cy="48" rx="8" ry="4" fill="#FDE68A"/>
  <ellipse cx="60" cy="60" rx="12" ry="5" fill="#FDE68A"/>
  <!-- Lotus Petals Base -->
  <path d="M40 72 Q60 82 80 72 Q70 88 60 89 Q50 88 40 72 Z" fill="#EC4899" stroke="#BE185D" stroke-width="1"/>
  <path d="M46 74 Q60 80 74 74 Q67 84 60 85 Q53 84 46 74 Z" fill="#F472B6"/>
  <!-- Ribbon / Banner -->
  <path d="M24 92 Q60 108 96 92 Q90 104 60 108 Q30 104 24 92 Z" fill="#1D4ED8"/>
  <text x="60" y="103" text-anchor="middle" font-size="7.5" font-family="'Sarabun', sans-serif" fill="#FFFFFF" font-weight="bold">สระหลวงพิทยาคม</text>
  <path d="M60 89 L57 95 L63 95 Z" fill="#D97706"/>
</svg>
SVG;
}

