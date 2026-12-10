/* @ds-bundle: {"format":4,"namespace":"KlassAppDesignSystem_df5836","components":[{"name":"Button","sourcePath":"components/actions/Button.jsx"},{"name":"GoogleDriveMark","sourcePath":"components/brand/GoogleDriveMark.jsx"},{"name":"SlackMark","sourcePath":"components/brand/SlackMark.jsx"},{"name":"WhatsAppMark","sourcePath":"components/brand/WhatsAppMark.jsx"},{"name":"Icon","sourcePath":"components/core/Icon.jsx"},{"name":"KpiCard","sourcePath":"components/data-display/KpiCard.jsx"},{"name":"Table","sourcePath":"components/data-display/Table.jsx"},{"name":"Checkbox","sourcePath":"components/forms/Checkbox.jsx"},{"name":"FormGroup","sourcePath":"components/forms/FormGroup.jsx"},{"name":"Badge","sourcePath":"components/surfaces/Badge.jsx"},{"name":"Card","sourcePath":"components/surfaces/Card.jsx"},{"name":"MarkRow"},{"name":"MarkField"},{"name":"StatusBanner"},{"name":"ExamSetTabs"},{"name":"ReportMix"},{"name":"Timeline"},{"name":"LockPill"},{"name":"DisplayName"},{"name":"ClassLabel"},{"name":"NotRecorded"},{"name":"ActionMenu"},{"name":"ListGroup"},{"name":"ListRow"}]} */

(() => {

const __ds_ns = (window.KlassAppDesignSystem_df5836 = window.KlassAppDesignSystem_df5836 || {});

const __ds_scope = {};

(__ds_ns.__errors = __ds_ns.__errors || []);

// components/actions/Button.jsx
try { (() => {
function _extends() { return _extends = Object.assign ? Object.assign.bind() : function (n) { for (var e = 1; e < arguments.length; e++) { var t = arguments[e]; for (var r in t) ({}).hasOwnProperty.call(t, r) && (n[r] = t[r]); } return n; }, _extends.apply(null, arguments); }
const VARIANTS = {
  primary: 'ds-btn-primary',
  success: 'ds-btn-primary',
  // RETIRED: white on #22C55E fails AA; the only passing green is primary
  danger: 'ds-btn-danger',
  warning: 'ds-btn-warning',
  outline: 'ds-btn-outline',
  ghost: 'ds-btn-ghost'
};
const SIZES = {
  sm: 'ds-btn-sm',
  md: 'ds-btn-md',
  lg: 'ds-btn-lg'
};
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function Button({
  variant = 'primary',
  size = 'md',
  href,
  type = 'button',
  disabled = false,
  loading = false,
  v2 = false,
  className = '',
  children,
  onClick
}) {
  const classes = cx('ds-btn', VARIANTS[variant] ?? VARIANTS.primary, SIZES[size] ?? SIZES.md, v2 && 'v2', loading && 'is-loading', className);
  const content = loading ? [/*#__PURE__*/React.createElement("span", {
    key: "s",
    className: "ds-btn-spinner",
    "aria-hidden": "true"
  }), /*#__PURE__*/React.createElement("span", {
    key: "l"
  }, children)] : children;
  if (href) {
    return /*#__PURE__*/React.createElement("a", _extends({
      href: href,
      className: classes,
      onClick: onClick,
      "aria-busy": loading || undefined
    }, disabled ? {
      'aria-disabled': true,
      tabIndex: -1
    } : {}), content);
  }
  return /*#__PURE__*/React.createElement("button", {
    type: type,
    className: classes,
    disabled: disabled,
    "aria-busy": loading || undefined,
    onClick: onClick
  }, content);
}
Object.assign(__ds_scope, { Button });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/actions/Button.jsx", error: String((e && e.message) || e) }); }

// components/brand/GoogleDriveMark.jsx
try { (() => {
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function GoogleDriveMark({
  decorative = true,
  className = '',
  style
}) {
  return /*#__PURE__*/React.createElement("svg", {
    xmlns: "http://www.w3.org/2000/svg",
    viewBox: "0 0 87.3 78",
    role: "img",
    focusable: "false",
    "aria-hidden": decorative ? 'true' : 'false',
    className: cx('brand-mark', 'brand-mark--drive', className),
    style: style
  }, decorative ? null : /*#__PURE__*/React.createElement("title", null, "Google Drive"), /*#__PURE__*/React.createElement("path", {
    fill: "#0066da",
    d: "m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8h-27.5c0 1.55.4 3.1 1.2 4.5z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#00ac47",
    d: "m43.65 25-13.75-23.8c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44a9.06 9.06 0 0 0 -1.2 4.5h27.5z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#ea4335",
    d: "m73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5h-27.502l5.852 11.5z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#00832d",
    d: "m43.65 25 13.75-23.8c-1.35-.8-2.9-1.2-4.5-1.2h-18.5c-1.6 0-3.15.45-4.5 1.2z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#2684fc",
    d: "m59.8 53h-32.3l-13.75 23.8c1.35.8 2.9 1.2 4.5 1.2h50.8c1.6 0 3.15-.45 4.5-1.2z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#ffba00",
    d: "m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3l-13.75 23.8 16.15 28h27.45c0-1.55-.4-3.1-1.2-4.5z"
  }));
}
Object.assign(__ds_scope, { GoogleDriveMark });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/brand/GoogleDriveMark.jsx", error: String((e && e.message) || e) }); }

// components/brand/SlackMark.jsx
try { (() => {
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function SlackMark({
  decorative = true,
  className = '',
  style
}) {
  return /*#__PURE__*/React.createElement("svg", {
    xmlns: "http://www.w3.org/2000/svg",
    viewBox: "0 0 127 127",
    role: "img",
    focusable: "false",
    "aria-hidden": decorative ? 'true' : 'false',
    className: cx('brand-mark', 'brand-mark--slack', className),
    style: style
  }, decorative ? null : /*#__PURE__*/React.createElement("title", null, "Slack"), /*#__PURE__*/React.createElement("path", {
    fill: "#E01E5A",
    d: "M27.2 80c0 7.3-5.9 13.2-13.2 13.2C6.7 93.2.8 87.3.8 80c0-7.3 5.9-13.2 13.2-13.2h13.2V80zm6.6 0c0-7.3 5.9-13.2 13.2-13.2 7.3 0 13.2 5.9 13.2 13.2v33c0 7.3-5.9 13.2-13.2 13.2-7.3 0-13.2-5.9-13.2-13.2V80z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#36C5F0",
    d: "M47 27c-7.3 0-13.2-5.9-13.2-13.2C33.8 6.5 39.7.6 47 .6c7.3 0 13.2 5.9 13.2 13.2V27H47zm0 6.7c7.3 0 13.2 5.9 13.2 13.2 0 7.3-5.9 13.2-13.2 13.2H13.9C6.6 60.1.7 54.2.7 46.9c0-7.3 5.9-13.2 13.2-13.2H47z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#2EB67D",
    d: "M99.9 46.9c0-7.3 5.9-13.2 13.2-13.2 7.3 0 13.2 5.9 13.2 13.2 0 7.3-5.9 13.2-13.2 13.2H99.9V46.9zm-6.6 0c0 7.3-5.9 13.2-13.2 13.2-7.3 0-13.2-5.9-13.2-13.2V13.8C66.9 6.5 72.8.6 80.1.6c7.3 0 13.2 5.9 13.2 13.2v33.1z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#ECB22E",
    d: "M80.1 99.8c7.3 0 13.2 5.9 13.2 13.2 0 7.3-5.9 13.2-13.2 13.2-7.3 0-13.2-5.9-13.2-13.2V99.8h13.2zm0-6.6c-7.3 0-13.2-5.9-13.2-13.2 0-7.3 5.9-13.2 13.2-13.2h33.1c7.3 0 13.2 5.9 13.2 13.2 0 7.3-5.9 13.2-13.2 13.2H80.1z"
  }));
}
Object.assign(__ds_scope, { SlackMark });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/brand/SlackMark.jsx", error: String((e && e.message) || e) }); }

// components/brand/WhatsAppMark.jsx
try { (() => {
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function WhatsAppMark({
  decorative = true,
  className = '',
  style
}) {
  return /*#__PURE__*/React.createElement("svg", {
    xmlns: "http://www.w3.org/2000/svg",
    viewBox: "0 0 175.216 175.552",
    role: "img",
    focusable: "false",
    "aria-hidden": decorative ? 'true' : 'false',
    className: cx('brand-mark', 'brand-mark--whatsapp', className),
    style: style
  }, decorative ? null : /*#__PURE__*/React.createElement("title", null, "WhatsApp"), /*#__PURE__*/React.createElement("path", {
    fill: "#25D366",
    d: "M87.184 25.227c-33.733 0-61.166 27.423-61.178 61.13a60.98 60.98 0 0 0 9.349 32.535l1.455 2.313-6.179 22.558 23.146-6.069 2.235 1.324c9.387 5.571 20.15 8.517 31.126 8.523h.023c33.707 0 61.14-27.426 61.153-61.135a60.75 60.75 0 0 0-17.895-43.251 60.75 60.75 0 0 0-43.235-17.928z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#fff",
    fillRule: "evenodd",
    d: "M68.772 55.603c-1.378-3.061-2.828-3.123-4.137-3.176l-3.524-.043c-1.226 0-3.218.46-4.902 2.3s-6.435 6.287-6.435 15.332 6.588 17.785 7.506 19.013 12.718 20.381 31.405 27.75c15.529 6.124 18.689 4.906 22.061 4.6s10.877-4.447 12.408-8.74 1.532-7.971 1.073-8.74-1.685-1.226-3.525-2.146-10.877-5.367-12.562-5.981-2.91-.919-4.137.921-4.746 5.979-5.819 7.206-2.144 1.381-3.984.462-7.76-2.861-14.784-9.124c-5.465-4.873-9.154-10.891-10.228-12.73s-.114-2.835.808-3.751c.825-.824 1.838-2.147 2.759-3.22s1.224-1.84 1.836-3.065.307-2.301-.153-3.22-4.032-10.011-5.666-13.647"
  }));
}
Object.assign(__ds_scope, { WhatsAppMark });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/brand/WhatsAppMark.jsx", error: String((e && e.message) || e) }); }

// components/core/Icon.jsx
try { (() => {
/* Heroicons v1 "outline" path data — the icon family the app already uses
   (KpiCard's glyph table is verbatim Heroicons v1). The eight KpiCard keys
   below are copied from the source bundle; the navigation glyphs are the
   matching Heroicons v1 outline members, added so app chrome doesn't need
   hand-drawn SVG. 24×24 viewBox, stroke 2, round caps, currentColor. */
const ICONS = {
  users: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z',
  classes: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
  exam: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
  whatsapp: 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
  book: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
  bell: 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
  dollar: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
  check: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
  home: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
  document: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
  upload: 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12',
  logout: 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1',
  search: 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
  plus: 'M12 4v16m8-8H4',
  menu: 'M4 6h16M4 12h16M4 18h16',
  close: 'M6 18L18 6M6 6l12 12',
  chevronDown: 'M19 9l-7 7-7-7',
  chevronLeft: 'M15 19l-7-7 7-7',
  chevronRight: 'M9 5l7 7-7 7',
  tick: 'M5 13l4 4L19 7',
  fallback: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'
};
const ALIASES = {
  door: 'classes',
  calendar: 'exam',
  message: 'whatsapp',
  library: 'book',
  notice: 'bell',
  money: 'dollar',
  tasks: 'check'
};
function Icon({
  name = 'fallback',
  size = 20,
  strokeWidth = 2,
  className = '',
  style,
  title
}) {
  const path = ICONS[ALIASES[name] ?? name] ?? ICONS.fallback;
  return /*#__PURE__*/React.createElement("svg", {
    width: size,
    height: size,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: strokeWidth,
    strokeLinecap: "round",
    strokeLinejoin: "round",
    className: className,
    style: style,
    role: "img",
    "aria-hidden": title ? 'false' : 'true',
    focusable: "false"
  }, title ? /*#__PURE__*/React.createElement("title", null, title) : null, /*#__PURE__*/React.createElement("path", {
    d: path
  }));
}
Object.assign(__ds_scope, { ICONS, Icon });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/core/Icon.jsx", error: String((e && e.message) || e) }); }

// components/data-display/KpiCard.jsx
try { (() => {
const COLORS = {
  blue: {
    bg: 'rgba(30,111,217,0.10)',
    text: 'var(--d-blue)'
  },
  green: {
    bg: 'rgba(22,163,74,0.10)',
    text: '#16A34A'
  },
  amber: {
    bg: 'rgba(217,119,6,0.10)',
    text: 'var(--d-amber)'
  },
  red: {
    bg: 'rgba(220,38,38,0.10)',
    text: 'var(--d-red)'
  },
  purple: {
    bg: 'rgba(139,92,246,0.10)',
    text: '#8B5CF6'
  }
};
const ICON_PATHS = {
  users: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z',
  classes: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
  exam: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
  whatsapp: 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
  book: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
  bell: 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
  dollar: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
  check: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
  fallback: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'
};
const ICON_ALIASES = {
  door: 'classes',
  calendar: 'exam',
  message: 'whatsapp',
  library: 'book',
  notice: 'bell',
  money: 'dollar',
  tasks: 'check'
};
function KpiCard({
  icon = '',
  value = '\u2014',
  label = '',
  color = 'blue',
  link = ''
}) {
  const tint = COLORS[color] ?? COLORS.blue;
  const pathKey = ICON_ALIASES[icon] ?? icon;
  const path = ICON_PATHS[pathKey] ?? ICON_PATHS.fallback;
  const body = /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("div", {
    className: "ds-kpi-icon-wrap",
    style: {
      background: tint.bg,
      color: tint.text
    }
  }, /*#__PURE__*/React.createElement("svg", {
    width: "24",
    height: "24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 2,
    viewBox: "0 0 24 24"
  }, /*#__PURE__*/React.createElement("path", {
    d: path
  }))), /*#__PURE__*/React.createElement("p", {
    className: "ds-kpi-value"
  }, value), /*#__PURE__*/React.createElement("p", {
    className: "ds-kpi-label"
  }, label));
  if (link) return /*#__PURE__*/React.createElement("a", {
    href: link,
    className: "ds-kpi-card group"
  }, body);
  return /*#__PURE__*/React.createElement("div", {
    className: "ds-kpi-card group"
  }, body);
}
Object.assign(__ds_scope, { KpiCard });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/data-display/KpiCard.jsx", error: String((e && e.message) || e) }); }

// components/data-display/Table.jsx
try { (() => {
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function Table({
  headers = [],
  density = 'comfortable',
  selectable = false,
  sortable = false,
  cardMobile = true,
  className = '',
  children
}) {
  const classes = cx('ds-table-ledger', density === 'compact' ? 'dt-compact' : 'dt-comfortable', cardMobile ? 'ds-table-card-mobile' : '', className);
  return /*#__PURE__*/React.createElement("div", {
    className: "ds-table-wrap"
  }, /*#__PURE__*/React.createElement("table", {
    className: classes
  }, headers.length > 0 ? /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, selectable ? /*#__PURE__*/React.createElement("th", {
    className: "dt-cell-check",
    style: {
      cursor: 'default'
    }
  }, /*#__PURE__*/React.createElement("label", {
    className: "dt-check-hit"
  }, /*#__PURE__*/React.createElement("input", {
    type: "checkbox",
    className: "dt-checkbox",
    id: "select-all",
    "aria-label": "Select all rows"
  }))) : null, headers.map(header => /*#__PURE__*/React.createElement("th", {
    key: header
  }, header, sortable ? /*#__PURE__*/React.createElement("span", {
    className: "dt-sort-arrow"
  }, "\u25B4") : null)))) : null, /*#__PURE__*/React.createElement("tbody", null, children)));
}
Object.assign(__ds_scope, { Table });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/data-display/Table.jsx", error: String((e && e.message) || e) }); }

// components/forms/Checkbox.jsx
try { (() => {
function Checkbox({
  label,
  name,
  value,
  type = 'checkbox',
  checked,
  defaultChecked,
  disabled = false,
  className = '',
  onChange
}) {
  const cls = ['ds-check', disabled && 'is-disabled', className].filter(Boolean).join(' ');
  return /*#__PURE__*/React.createElement("label", {
    className: cls
  }, /*#__PURE__*/React.createElement("input", {
    type: type,
    name: name,
    value: value,
    checked: checked,
    defaultChecked: defaultChecked,
    disabled: disabled,
    onChange: onChange
  }), /*#__PURE__*/React.createElement("span", null, label));
}
Object.assign(__ds_scope, { Checkbox });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/forms/Checkbox.jsx", error: String((e && e.message) || e) }); }

// components/forms/FormGroup.jsx
try { (() => {
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function slug(input) {
  return String(input).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}
function FormGroup({
  label,
  name = '',
  type = 'text',
  value,
  error,
  required = false,
  placeholder,
  help,
  options = {},
  className = '',
  children,
  onChange
}) {
  const labelClass = cx('ds-form-label', required ? 'ds-form-label-required' : '');
  const inputClass = cx('ds-form-input', error ? 'ds-form-input-error' : '', type === 'select' ? 'ds-form-select' : '', type === 'textarea' ? 'ds-form-textarea' : '');
  const inputId = name || slug(label ?? '');
  return /*#__PURE__*/React.createElement("div", {
    className: cx('ds-form-group', className)
  }, label ? /*#__PURE__*/React.createElement("label", {
    htmlFor: inputId,
    className: labelClass
  }, label) : null, type === 'select' ? /*#__PURE__*/React.createElement("select", {
    name: name,
    id: inputId,
    className: inputClass,
    required: required,
    defaultValue: value,
    onChange: onChange
  }, placeholder ? /*#__PURE__*/React.createElement("option", {
    value: ""
  }, placeholder) : null, Object.entries(options).map(([key, optionLabel]) => /*#__PURE__*/React.createElement("option", {
    key: key,
    value: key
  }, optionLabel))) : type === 'textarea' ? /*#__PURE__*/React.createElement("textarea", {
    name: name,
    id: inputId,
    className: inputClass,
    placeholder: placeholder,
    required: required,
    defaultValue: value,
    onChange: onChange
  }) : /*#__PURE__*/React.createElement("input", {
    type: type,
    name: name,
    id: inputId,
    className: inputClass,
    placeholder: placeholder,
    required: required,
    defaultValue: value,
    onChange: onChange
  }), error ? /*#__PURE__*/React.createElement("p", {
    className: "ds-form-error"
  }, error) : null, help ? /*#__PURE__*/React.createElement("p", {
    className: "ds-form-help"
  }, help) : null, children);
}
Object.assign(__ds_scope, { FormGroup });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/forms/FormGroup.jsx", error: String((e && e.message) || e) }); }

// components/surfaces/Badge.jsx
try { (() => {
const KNOWN_VARIANTS = ['pending', 'approved', 'rejected', 'paid', 'unpaid', 'active', 'inactive', 'warning', 'info'];
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function Badge({
  variant = 'info',
  size = 'sm',
  className = '',
  children
}) {
  const safeVariant = KNOWN_VARIANTS.includes(variant) ? variant : 'info';
  return /*#__PURE__*/React.createElement("span", {
    className: cx('ds-badge', `ds-badge-${safeVariant}`, `ds-badge-${size}`, className)
  }, children);
}
Object.assign(__ds_scope, { Badge });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/surfaces/Badge.jsx", error: String((e && e.message) || e) }); }

// components/surfaces/Card.jsx
try { (() => {
const PADDINGS = {
  default: 'ds-card-padding-default',
  sm: 'ds-card-padding-sm',
  none: 'ds-card-padding-none',
  lg: 'ds-card-padding-lg'
};
const SHADOWS = {
  sm: 'ds-card-shadow-sm',
  md: 'ds-card-shadow-md',
  lg: 'ds-card-shadow-lg',
  none: ''
};
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function Card({
  padding = 'default',
  shadow = 'sm',
  hover = false,
  title,
  className = '',
  children,
  style
}) {
  const classes = cx('ds-card', PADDINGS[padding] ?? PADDINGS.default, SHADOWS[shadow] ?? SHADOWS.sm, hover ? 'ds-card-hover' : '', className);
  return /*#__PURE__*/React.createElement("div", {
    className: classes,
    style: style
  }, title ? /*#__PURE__*/React.createElement("h3", {
    className: "ds-card-title"
  }, title) : null, children);
}
Object.assign(__ds_scope, { Card });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/surfaces/Card.jsx", error: String((e && e.message) || e) }); }

// components/marks/MarkRow.jsx  (added 2026-11-12: SaveStatus, MarkField, MarkRow)
try { (() => {
const h = React.createElement;
const STATES = ['saved', 'pending', 'error', 'typing', 'blank', 'nomark'];
const LABELS = {
  saved: 'Saved',
  pending: 'Not saved yet',
  error: 'Check this mark',
  typing: 'Typing',
  blank: 'Not entered',
  nomark: 'Saved · no mark'
};
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function safe(state) {
  if (state === 'absent') return 'nomark'; // retired name: ABS is for attendance only (2026-11-22)
  return STATES.includes(state) ? state : 'blank';
}
function glyph(children, strokeWidth) {
  return h('svg', {
    width: 13, height: 13, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor',
    strokeWidth: strokeWidth, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true'
  }, children);
}
function SaveStatus({
  state = 'blank',
  label,
  className = ''
}) {
  const s = safe(state);
  let icon = null;
  if (s === 'saved' || s === 'nomark') icon = glyph(h('path', { d: 'M20 6L9 17l-5-5' }), 3);
  if (s === 'pending') icon = glyph([h('circle', { key: 'c', cx: 12, cy: 12, r: 9 }), h('path', { key: 'p', d: 'M12 7v5l3 2' })], 2.5);
  return h('span', { className: cx('ds-savestatus', 'ds-savestatus--' + s, className) }, icon, h('span', null, label ?? LABELS[s]));
}
function MarkField({
  value = '',
  state = 'blank',
  name = 'this learner',
  size = 'phone',
  showNoMark = true,
  showAbs,
  disabled = false,
  onChange,
  onToggleNoMark,
  onToggleAbsent,
  className = ''
}) {
  const s = safe(state);
  const noMark = s === 'nomark';
  const showControl = showAbs === false ? false : showNoMark;
  const toggle = onToggleNoMark || onToggleAbsent;
  return h('span', { className: cx('ds-markfield', size === 'desktop' && 'ds-markfield--desktop', className) },
    showControl ? h('button', {
      type: 'button',
      className: 'ds-markfield__nomark',
      'aria-pressed': noMark ? 'true' : 'false',
      'aria-label': 'No mark for ' + name,
      disabled: disabled,
      onClick: toggle
    }, '\u2013') : null,
    h('input', {
      className: cx('ds-markfield__input', 'ds-markfield__input--' + s),
      value: noMark ? '\u2013' : value,
      inputMode: 'numeric',
      'aria-label': 'Mark for ' + name,
      'aria-invalid': s === 'error' ? 'true' : undefined,
      readOnly: noMark || !onChange,
      disabled: disabled,
      onChange: onChange ? e => onChange(e.target.value) : undefined
    }));
}
function MarkRow({
  name,
  number,
  group,
  value = '',
  state = 'blank',
  statusLabel,
  size = 'phone',
  showNoMark = true,
  showAbs,
  onChange,
  onToggleNoMark,
  onToggleAbsent,
  className = ''
}) {
  const s = safe(state);
  const meta = [number, group].filter(Boolean).join(' · ');
  return h('div', { className: cx('ds-markrow', 'ds-markrow--' + s, className) },
    h('div', { className: 'ds-markrow__who' },
      h('div', { className: 'ds-markrow__name' }, name),
      meta ? h('div', { className: 'ds-markrow__meta' }, meta) : null,
      h(SaveStatus, { state: s, label: statusLabel })),
    h(MarkField, { value: value, state: s, name: name, size: size, showNoMark: showNoMark, showAbs: showAbs, onChange: onChange, onToggleNoMark: onToggleNoMark, onToggleAbsent: onToggleAbsent }));
}
Object.assign(__ds_scope, { SaveStatus, MarkField, MarkRow });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/marks/MarkRow.jsx", error: String((e && e.message) || e) }); }

// components/marks/StatusBanner.jsx  (added 2026-11-12)
try { (() => {
const h = React.createElement;
const VARIANTS = ['info', 'offline', 'verified'];
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function icon(variant) {
  const base = {
    width: 20, height: 20, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2,
    strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true', className: 'ds-statusbanner__icon'
  };
  const p = (d, k) => h('path', { key: k, d: d });
  if (variant === 'offline') {
    return h('svg', base, [p('M2 2l20 20', 'a'), p('M8.5 16.5a5 5 0 017 0', 'b'), p('M5 12.9a10 10 0 015.2-2.7', 'c'), p('M19 12.9a10 10 0 00-2.1-1.5', 'd'), p('M2 8.8a15 15 0 014.2-2.6', 'e'), p('M22 8.8a15 15 0 00-11.3-3.7', 'f'), p('M12 20h.01', 'g')]);
  }
  if (variant === 'verified') {
    return h('svg', base, [p('M12 3l7 3v6c0 4.5-3 7.6-7 9-4-1.4-7-4.5-7-9V6l7-3z', 'a'), p('M9 12l2 2 4-4', 'b')]);
  }
  return h('svg', base, [h('circle', { key: 'a', cx: 12, cy: 12, r: 9 }), p('M12 11v5', 'b'), p('M12 7.5h.01', 'c')]);
}
function StatusBanner({
  variant = 'info',
  title,
  code,
  action,
  className = '',
  children
}) {
  const v = VARIANTS.includes(variant) ? variant : 'info';
  return h('div', { className: cx('ds-statusbanner', 'ds-statusbanner--' + v, className), role: 'status' },
    icon(v),
    h('div', { className: 'ds-statusbanner__body' },
      title ? h('strong', null, title, ' ') : null,
      children,
      code ? h('div', { className: 'ds-statusbanner__code' }, code) : null),
    action || null);
}
Object.assign(__ds_scope, { StatusBanner });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/marks/StatusBanner.jsx", error: String((e && e.message) || e) }); }

// components/marks/ExamSetTabs.jsx  (added 2026-11-12)
try { (() => {
const h = React.createElement;
const STATUS = { released: 'Released', approving: 'Approving', open: 'Marks coming in' };
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function lock(size, label) {
  return h('svg', Object.assign({
    width: size, height: size, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2.5,
    strokeLinecap: 'round', strokeLinejoin: 'round'
  }, label ? { role: 'img', 'aria-label': label } : { 'aria-hidden': 'true' }),
    h('rect', { x: 4, y: 11, width: 16, height: 10, rx: 2 }),
    h('path', { d: 'M8 11V7a4 4 0 018 0v4' }));
}
function ExamSetTabs({
  sets = [],
  value,
  onChange,
  compact = false,
  label = 'Exam set',
  className = ''
}) {
  return h('div', { role: 'tablist', 'aria-label': label, className: cx('ds-settabs', compact && 'ds-settabs--compact', className) },
    sets.map(t => {
      const st = STATUS[t.status] ? t.status : 'open';
      const text = t.statusLabel ?? STATUS[st];
      const selected = t.id === value;
      return h('button', {
        key: t.id,
        type: 'button',
        role: 'tab',
        'aria-selected': selected ? 'true' : 'false',
        'aria-label': compact ? t.name + ', ' + text + (st === 'released' ? ', locked' : '') : undefined,
        className: 'ds-settab',
        onClick: onChange ? () => onChange(t.id) : undefined
      },
        h('span', { className: 'ds-settab__name' }, compact && t.short ? t.short : t.name, st === 'released' ? lock(compact ? 12 : 14, compact ? null : 'Locked') : null),
        compact
          ? h('span', { className: cx('ds-settab__status', 'ds-settab__status--' + st) }, text)
          : h('span', { className: 'ds-settab__meta' },
              h('span', { className: cx('ds-setpill', 'ds-setpill--' + st) }, text),
              t.note ? h('span', { className: 'ds-settab__note' }, t.note) : null));
    }));
}
Object.assign(__ds_scope, { ExamSetTabs });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/marks/ExamSetTabs.jsx", error: String((e && e.message) || e) }); }

// components/marks/ReportMix.jsx  (added 2026-11-12)
try { (() => {
const h = React.createElement;
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function num(v) {
  const n = Number(v);
  return Number.isFinite(n) ? n : 0;
}
function ReportMix({
  sets = [],
  onChange,
  className = ''
}) {
  const on = sets.filter(s => s.on);
  const total = on.reduce((a, s) => a + num(s.weight), 0);
  const ok = total === 100;
  const update = (id, patch) => {
    if (onChange) onChange(sets.map(s => s.id === id ? Object.assign({}, s, patch) : s));
  };
  const message = ok ? 'Adds up to 100' : total < 100 ? 100 - total + ' more to reach 100' : total - 100 + ' over 100';
  const tick = h('svg', {
    width: 16, height: 16, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 3,
    strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true'
  }, h('path', { d: 'M20 6L9 17l-5-5' }));
  const shown = on.filter(s => num(s.weight) > 0);
  return h('div', { className: cx('ds-mix', className) },
    sets.map(s => h('div', { key: s.id, className: cx('ds-mix__row', !s.on && 'ds-mix__row--off') },
      h('label', { className: 'ds-mix__label' },
        h('input', {
          type: 'checkbox',
          className: 'ds-switch',
          checked: !!s.on,
          readOnly: !onChange,
          onChange: onChange ? e => update(s.id, { on: e.target.checked }) : undefined
        }),
        h('span', { className: 'ds-mix__name' },
          h('strong', null, s.name),
          s.detail ? h('span', { className: 'ds-mix__detail' }, s.detail) : null)),
      h('span', { className: 'ds-mix__weight' },
        h('span', null, 'Weight'),
        h('input', {
          className: 'ds-mix__input',
          value: s.on ? String(s.weight ?? '') : '0',
          inputMode: 'numeric',
          disabled: !s.on,
          readOnly: !onChange,
          'aria-label': 'Weight for ' + s.name + ', percent',
          onChange: onChange ? e => update(s.id, { weight: e.target.value.replace(/[^0-9]/g, '').slice(0, 3) }) : undefined
        }),
        h('span', null, '%')))),
    h('div', { className: 'ds-mix__total' },
      h('strong', { className: 'ds-mix__total-label' }, 'Total'),
      h('span', { className: ok ? 'ds-mix__ok' : 'ds-mix__bad', role: 'status' }, ok ? tick : null, message),
      h('strong', { className: 'ds-mix__sum' }, total + '%')),
    shown.length ? h('div', {
      className: 'ds-mix__bar',
      role: 'img',
      'aria-label': shown.map(s => s.name + ' ' + num(s.weight) + ' percent').join(', ')
    }, shown.map((s, i) => h('div', {
      key: s.id,
      className: 'ds-mix__seg ds-mix__seg--' + i % 3,
      style: { flex: num(s.weight) + ' 1 0' }
    }, (s.short || s.name) + ' ' + num(s.weight) + '%'))) : null);
}
Object.assign(__ds_scope, { ReportMix });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/marks/ReportMix.jsx", error: String((e && e.message) || e) }); }

// components/marks/Timeline.jsx  (added 2026-11-12)
try { (() => {
const h = React.createElement;
const KINDS = ['released', 'approved', 'returned', 'changed', 'entered'];
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function Timeline({
  events = [],
  className = ''
}) {
  return h('ol', { className: cx('ds-timeline', className) },
    events.map((e, i) => {
      const k = KINDS.includes(e.kind) ? e.kind : 'entered';
      return h('li', { key: i, className: 'ds-timeline__item' },
        h('div', { className: 'ds-timeline__rail', 'aria-hidden': 'true' },
          h('span', { className: 'ds-timeline__dot ds-timeline__dot--' + k }),
          h('span', { className: 'ds-timeline__line' })),
        h('div', { className: 'ds-timeline__body' },
          h('div', { className: 'ds-timeline__head' },
            h('strong', null, e.title),
            e.change ? h('span', { className: 'ds-timeline__change' }, e.change) : null,
            e.when ? h('span', { className: 'ds-timeline__when' }, e.when) : null),
          e.who ? h('div', { className: 'ds-timeline__who' }, e.who) : null,
          e.detail ? h('div', { className: 'ds-timeline__detail' }, e.detail) : null,
          e.note ? h('div', { className: 'ds-timeline__note' }, e.note) : null));
    }));
}
Object.assign(__ds_scope, { Timeline });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/marks/Timeline.jsx", error: String((e && e.message) || e) }); }

// components/marks/LockPill.jsx  (added 2026-11-12)
try { (() => {
const h = React.createElement;
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function LockPill({
  className = '',
  children
}) {
  return h('span', { className: cx('ds-lockpill', className) },
    h('svg', {
      width: 13, height: 13, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2.5,
      strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true'
    }, h('rect', { x: 4, y: 11, width: 16, height: 10, rx: 2 }), h('path', { d: 'M8 11V7a4 4 0 018 0v4' })),
    children ?? 'Released and locked');
}
Object.assign(__ds_scope, { LockPill });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/marks/LockPill.jsx", error: String((e && e.message) || e) }); }


__ds_ns.Button = __ds_scope.Button;

__ds_ns.GoogleDriveMark = __ds_scope.GoogleDriveMark;

__ds_ns.SlackMark = __ds_scope.SlackMark;

__ds_ns.WhatsAppMark = __ds_scope.WhatsAppMark;

__ds_ns.ICONS = __ds_scope.ICONS;

__ds_ns.Icon = __ds_scope.Icon;

__ds_ns.KpiCard = __ds_scope.KpiCard;

__ds_ns.Table = __ds_scope.Table;

__ds_ns.Checkbox = __ds_scope.Checkbox;

__ds_ns.FormGroup = __ds_scope.FormGroup;

__ds_ns.Badge = __ds_scope.Badge;

__ds_ns.Card = __ds_scope.Card;

__ds_ns.SaveStatus = __ds_scope.SaveStatus;

__ds_ns.MarkRow = __ds_scope.MarkRow;

__ds_ns.MarkField = __ds_scope.MarkField;

__ds_ns.StatusBanner = __ds_scope.StatusBanner;

__ds_ns.ExamSetTabs = __ds_scope.ExamSetTabs;

__ds_ns.ReportMix = __ds_scope.ReportMix;

__ds_ns.Timeline = __ds_scope.Timeline;

__ds_ns.LockPill = __ds_scope.LockPill;

// components/v2/DisplayName.jsx  (V2-1, proposed 2026-11-29)
try { (() => {
const h = React.createElement;
const ACRONYMS = ['SST', 'ICT', 'PE', 'RE', 'CRE', 'IRE', 'PTC', 'MTC', 'HSC', 'IST'];
const ROMAN = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function titleCase(s) {
  const L = /\p{L}/u;
  let out = '', prev = '', prev2 = '';
  for (const ch of s) {
    if (L.test(ch)) {
      const joined = L.test(prev) || prev === '_' || ((prev === "'" || prev === '’' || prev === '.') && L.test(prev2));
      out += joined ? ch : ch.toUpperCase();
    } else out += ch;
    prev2 = prev; prev = ch;
  }
  return out;
}
function properName(value) {
  const v = String(value == null ? '' : value).trim();
  if (v === '') return '';
  const letters = v.replace(/[^\p{L}]/gu, '');
  if (letters !== '' && letters !== letters.toLowerCase() && letters !== letters.toUpperCase()) return v;
  let t = titleCase(v.toLowerCase());
  t = t.replace(/\b(Mc|Mac)([a-z])/gu, (m, a, b) => a + b.toUpperCase());
  t = t.replace(/\b([A-Z])'([a-z])(?=[a-z])/gu, (m, a, b) => a + "'" + b.toUpperCase());
  return t.split(/(\s+)/u).map(part => {
    const up = part.toUpperCase();
    const m = up.match(/^\(([A-Z]+)\)$/u);
    if (m) return (ROMAN.includes(m[1]) || m[1].length <= 5) ? '(' + m[1] + ')' : part;
    if (/^\d+(St|Nd|Rd|Th)$/u.test(part)) return part.toLowerCase().replace(/^(\d+)(.*)$/u, (x, n, sfx) => n + sfx);
    if (ACRONYMS.includes(up) || ROMAN.includes(up)) return up;
    return part;
  }).join('');
}
function DisplayName({ children, value, className = '' }) {
  const raw = value != null ? value : (Array.isArray(children) ? children.join('') : children);
  return h('span', { className: cx('ds-displayname', className) }, properName(raw));
}
Object.assign(__ds_scope, { properName, DisplayName });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/v2/DisplayName.jsx", error: String((e && e.message) || e) }); }

// components/v2/ClassLabel.jsx  (V2-7)
try { (() => {
const h = React.createElement;
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function ClassLabel({ name, stream, className = '' }) {
  const label = __ds_scope.properName(name);
  return h('span', { className: cx('ds-classlabel', className) },
    label,
    stream ? h('span', { className: 'ds-classlabel__stream' }, ' · ', String(stream)) : null);
}
Object.assign(__ds_scope, { ClassLabel });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/v2/ClassLabel.jsx", error: String((e && e.message) || e) }); }

// components/v2/NotRecorded.jsx  (V2-6)
try { (() => {
const h = React.createElement;
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function NotRecorded({ className = '', children }) {
  return h('span', { className: cx('ds-notrecorded', className) }, children == null ? 'Not recorded' : children);
}
Object.assign(__ds_scope, { NotRecorded });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/v2/NotRecorded.jsx", error: String((e && e.message) || e) }); }

// components/v2/ActionMenu.jsx  (V2-2)
try { (() => {
const h = React.createElement;
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
function ActionMenu({ label = 'Actions', items = [], align = 'end', className = '' }) {
  const ref = React.useRef(null);
  React.useEffect(() => {
    const el = ref.current;
    if (!el) return undefined;
    const onDoc = e => { if (el.open && !el.contains(e.target)) el.open = false; };
    const onKey = e => {
      if (e.key === 'Escape' && el.open) {
        el.open = false;
        const s = el.querySelector('summary');
        if (s) s.focus();
      }
    };
    document.addEventListener('click', onDoc);
    document.addEventListener('keydown', onKey);
    return () => { document.removeEventListener('click', onDoc); document.removeEventListener('keydown', onKey); };
  }, []);
  const close = () => { if (ref.current) ref.current.open = false; };
  return h('details', { ref, className: cx('ds-actionmenu', align === 'start' && 'ds-actionmenu--start', className) },
    h('summary', { className: 'ds-actionmenu__btn' }, label, h('span', { 'aria-hidden': 'true', className: 'ds-actionmenu__caret' }, '▾')),
    h('div', { className: 'ds-actionmenu__items', role: 'group', 'aria-label': label },
      items.map((it, i) => {
        const cls = cx('ds-actionmenu__item', it.danger && 'ds-actionmenu__item--danger');
        if (it.href) {
          return h('a', { key: i, className: cls, href: it.href, onClick: () => { close(); if (it.onClick) it.onClick(); } }, it.label);
        }
        return h('button', { key: i, type: 'button', className: cls, disabled: !!it.disabled, onClick: () => { close(); if (it.onClick) it.onClick(); } }, it.label);
      })));
}
Object.assign(__ds_scope, { ActionMenu });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/v2/ActionMenu.jsx", error: String((e && e.message) || e) }); }

// components/v2/ListGroup.jsx  (V2-5)
try { (() => {
const h = React.createElement;
function cx(...parts) {
  return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
}
let __lgid = 0;
function ListGroup({ title, count, className = '', children }) {
  const id = React.useRef('ds-lg-' + (++__lgid)).current;
  return h('section', { className: cx('ds-listgroup', className), 'aria-labelledby': id },
    h('h3', { className: 'ds-listgroup__title', id },
      title, count != null ? h('span', { className: 'ds-listgroup__count' }, ' (', count, ')') : null),
    h('div', { className: 'ds-listgroup__rows', role: 'list' }, children));
}
function ListRow({ title, meta, href, className = '', children }) {
  const main = href
    ? h('a', { className: 'ds-listrow__title', href }, title)
    : h('span', { className: 'ds-listrow__title' }, title);
  return h('div', { className: cx('ds-listrow', className), role: 'listitem' },
    h('div', { className: 'ds-listrow__main' }, main, meta ? h('span', { className: 'ds-listrow__meta' }, meta) : null),
    children ? h('div', { className: 'ds-listrow__side' }, children) : null);
}
Object.assign(__ds_scope, { ListGroup, ListRow });
})(); } catch (e) { __ds_ns.__errors.push({ path: "components/v2/ListGroup.jsx", error: String((e && e.message) || e) }); }

__ds_ns.properName = __ds_scope.properName;

__ds_ns.DisplayName = __ds_scope.DisplayName;

__ds_ns.ClassLabel = __ds_scope.ClassLabel;

__ds_ns.NotRecorded = __ds_scope.NotRecorded;

__ds_ns.ActionMenu = __ds_scope.ActionMenu;

__ds_ns.ListGroup = __ds_scope.ListGroup;

__ds_ns.ListRow = __ds_scope.ListRow;

})();
