import * as React from 'react';

/**
 * Button — the KlassApp action button. Blade equivalent: `<x-button>`.
 * @replaces button
 */
export interface ButtonProps {
  /** Visual style. Emits `.ds-btn-{variant}`. Unknown values fall back to `primary`. **`success` is retired** — it renders as `primary` (white on #22C55E was 2.28:1; the only AA green is primary itself). Use `--d-success` for badges/alerts, not buttons. */
  variant?: "warning" | "primary" | "success" | "danger" | "outline" | "ghost";
  /** Size. Emits `.ds-btn-{size}`. `.ds-btn-md` restates the base (8px 18px / 0.85rem). All three sizes render **44px tall** — the touch-target rule sets `min-height: 44px` on every `.ds-btn`, so `sm` differs from `md` only in padding-x and font size. */
  size?: "sm" | "md" | "lg";
  /** When set, renders an `<a href>` instead of a `<button>`. */
  href?: string;
  /** Only applies when `href` is unset. */
  type?: "button" | "submit";
  /** On an `<a>`, renders `aria-disabled` + `tabindex="-1"` rather than `disabled`. */
  disabled?: boolean;
  /** PROPOSED. Prepends a 14px spinner, sets `aria-busy`, blocks pointer events. The label stays, so width never changes. */
  loading?: boolean;
  /** PROPOSED. Opts into `controls-v2.css` fixes: AA-passing success/warning fills and single-dim disabled. */
  v2?: boolean;
  /** Extra classes appended after the `ds-btn-*` set. Blade equivalent: `class`. */
  className?: string;
  onClick?: (e: React.MouseEvent) => void;
  children?: React.ReactNode;
}

export declare const Button: React.ComponentType<ButtonProps>;

/**
 * GoogleDriveMark — the official Google Drive logo mark. Never recolour the triangle.
 */
export interface GoogleDriveMarkProps {
  /** When true (default) the mark is `aria-hidden` with no `<title>`. */
  decorative?: boolean;
  className?: string;
  /** Sizing is by CSS/inline style — the SVG carries no intrinsic width. */
  style?: React.CSSProperties;
}

export declare const GoogleDriveMark: React.ComponentType<GoogleDriveMarkProps>;

/**
 * SlackMark — the official Slack logo mark (2019 hash). Never recolour it.
 */
export interface SlackMarkProps {
  /** When true (default) the mark is `aria-hidden` with no `<title>`. */
  decorative?: boolean;
  className?: string;
  /** Sizing is by CSS/inline style — the SVG carries no intrinsic width. */
  style?: React.CSSProperties;
}

export declare const SlackMark: React.ComponentType<SlackMarkProps>;

/**
 * WhatsAppMark — the official WhatsApp logo mark. Never recolour the #25D366 green.
 */
export interface WhatsAppMarkProps {
  /** When true (default) the mark is `aria-hidden` with no `<title>`. */
  decorative?: boolean;
  className?: string;
  /** Sizing is by CSS/inline style — the SVG carries no intrinsic width. */
  style?: React.CSSProperties;
}

export declare const WhatsAppMark: React.ComponentType<WhatsAppMarkProps>;

/**
 * Icon — Heroicons v1 outline glyph, stroked in `currentColor`.
 * Intentional addition: the source ships icon paths inline inside KpiCard only;
 * this wrapper exposes the same family for app chrome (sidebar, toolbars).
 */
export interface IconProps {
  /** Glyph key. KpiCard keys (users, classes/door, exam/calendar, whatsapp/message, book/library, bell/notice, dollar/money, check/tasks) plus chrome glyphs: home, document, upload, logout, search, plus, menu, close, chevronDown, chevronLeft, chevronRight, tick. */
  name?: string;
  /** Rendered square size in px. 20 inline, 24 in nav, 18 in dense toolbars. */
  size?: number;
  /** Stroke width; 2 everywhere in the app. */
  strokeWidth?: number;
  className?: string;
  style?: React.CSSProperties;
  /** Pass only when the icon is the sole label — adds a `<title>` and unsets `aria-hidden`. */
  title?: string;
}

export declare const Icon: React.ComponentType<IconProps>;

/**
 * KpiCard — the dashboard metric tile that opens every role dashboard.
 */
export interface KpiCardProps {
  /** Icon key: users · classes/door · exam/calendar · whatsapp/message · book/library · bell/notice · dollar/money · check/tasks. Anything else renders the info-circle fallback. */
  icon?: string;
  /** The headline figure. Defaults to an em dash — which is what an un-synced school shows. */
  value?: string | number;
  /** Caption under the value. */
  label?: string;
  /** Tints the icon chip only. Unknown values fall back to `blue`. */
  color?: "blue" | "green" | "amber" | "red" | "purple";
  /** When set, the whole card becomes an `<a href>` and gains the hover lift. */
  link?: string;
}

export declare const KpiCard: React.ComponentType<KpiCardProps>;

/**
 * Table — the KlassApp ledger table: sticky blue-ruled header, green hover rail.
 * @replaces table
 */
export interface TableProps {
  /** Column header labels. When empty, no `<thead>` is rendered. */
  headers?: string[];
  /** Declared upstream but **never referenced** — emits no class and has no effect. Kept for API parity. */
  striped?: boolean;
  /** Declared upstream but **never referenced** — emits no class. Row hover comes from `.ds-table-ledger` itself. */
  hover?: boolean;
  /** Emits `.dt-compact` (12px/16px cells) or `.dt-comfortable` (18px/20px). */
  density?: "comfortable" | "compact";
  /** Prepends a checkbox header cell (`.dt-cell-check` + `.dt-checkbox`). */
  selectable?: boolean;
  /** Appends a `.dt-sort-arrow` glyph to every header cell. */
  sortable?: boolean;
  /** Stacked-card layout at ≤767px via `.ds-table-card-mobile`. Default true. */
  cardMobile?: boolean;
  /** Extra classes appended to the `<table>`. */
  className?: string;
  /** `<tr>` rows — rendered into `<tbody>`. */
  children?: React.ReactNode;
}

export declare const Table: React.ComponentType<TableProps>;

/**
 * Checkbox — PROPOSED checkbox/radio row. Extends `.dt-checkbox` (18px, accent-color --d-blue);
 * the whole label row is the 44px hit target. Emits `.ds-check`.
 */
export interface CheckboxProps {
  label: React.ReactNode;
  name?: string;
  value?: string;
  /** `radio` renders a radio with identical metrics. */
  type?: "checkbox" | "radio";
  checked?: boolean;
  defaultChecked?: boolean;
  disabled?: boolean;
  className?: string;
  onChange?: (e: React.ChangeEvent<HTMLInputElement>) => void;
}

export declare const Checkbox: React.ComponentType<CheckboxProps>;

/**
 * FormGroup — label + control + error/help, the only form primitive in the system.
 */
export interface FormGroupProps {
  /** Label text. Omit for an unlabelled control. */
  label?: string;
  /** `name` attribute; also the `id` the label points at. Falls back to a slug of `label`. */
  name?: string;
  /** Control to render. `select` and `textarea` swap the element. */
  type?: "number" | "text" | "email" | "select" | "textarea" | "date";
  /** Initial value (uncontrolled default; Blade reads `old($name, $value)`). */
  value?: string | number;
  /** Validation message — adds `.ds-form-input-error` and renders `.ds-form-error`. */
  error?: string;
  /** Adds `.ds-form-label-required` (the red asterisk) and the `required` attribute. */
  required?: boolean;
  placeholder?: string;
  /** Hint text rendered below the control as `.ds-form-help`. */
  help?: string;
  /** `select` options as `{ value: label }`. */
  options?: Record<string, string>;
  /** Extra classes on the `.ds-form-group` wrapper. Blade equivalent: `class`. */
  className?: string;
  onChange?: (e: React.ChangeEvent<any>) => void;
  /** Extra content appended inside the wrapper (the Blade `$slot`). */
  children?: React.ReactNode;
}

export declare const FormGroup: React.ComponentType<FormGroupProps>;

/**
 * Badge — the KlassApp status pill; the only way statuses are shown in tables and lists.
 */
export interface BadgeProps {
  /** Status colour. Unknown values fall back to `info` (the Blade whitelist behaviour). */
  variant?: "pending" | "approved" | "rejected" | "paid" | "unpaid" | "active" | "inactive" | "warning" | "info";
  /** Emits `.ds-badge-{size}`. */
  size?: "sm" | "md";
  /** Extra classes appended after the `ds-badge-*` set. Blade equivalent: `class`. */
  className?: string;
  children?: React.ReactNode;
}

export declare const Badge: React.ComponentType<BadgeProps>;

/**
 * Card — the KlassApp surface container: white, 14px radius, hairline ring.
 */
export interface CardProps {
  /** Emits `.ds-card-padding-{padding}` — 20px / 14px / 28px / 0. */
  padding?: "sm" | "lg" | "default" | "none";
  /** Emits `.ds-card-shadow-{shadow}`; `none` emits no shadow class at all. */
  shadow?: "sm" | "md" | "lg" | "none";
  /** Adds `.ds-card-hover` — 1px lift plus a stronger ring on hover. */
  hover?: boolean;
  /** Optional heading rendered as `<h3 class="ds-card-title">` above the content. */
  title?: string;
  /** Extra classes appended after the `ds-card-*` set. Blade equivalent: `class`. */
  className?: string;
  style?: React.CSSProperties;
  children?: React.ReactNode;
}

export declare const Card: React.ComponentType<CardProps>;

/* ── Marks components (added 2026-11-12, designed ahead of the app) ── */

/** How far a mark has got: the same six words everywhere a mark is entered. */
/** `nomark` = no mark was given (shown as an en dash, counts as 0). `absent` is the retired name for it and still works. ABS is for attendance only. */
export type MarkState = "saved" | "pending" | "error" | "typing" | "blank" | "nomark" | "absent";

/**
 * MarkRow — one learner in a marks list: name, number, save status and the mark field.
 */
export interface MarkRowProps {
  /** The learner's full name. Also used in the field's accessible labels. */
  name: string;
  /** The learner's KLS number, shown under the name. */
  number?: string;
  /** Class or stream, shown after the number. */
  group?: string;
  /** The mark as typed. Ignored when `state` is `nomark` (the field shows an en dash). */
  value?: string;
  /** `saved` only once the server has confirmed the mark; `pending` until then. */
  state?: MarkState;
  /** Replaces the default status words, for example "Above 100". */
  statusLabel?: string;
  /** `phone` = 48px controls; `desktop` = 44px. */
  size?: "phone" | "desktop";
  /** Hide the no-mark control where it is recorded elsewhere. */
  /** Show the no-mark control. Default true. */
  showNoMark?: boolean;
  /** Retired name for `showNoMark`. */
  showAbs?: boolean;
  onChange?: (value: string) => void;
  onToggleNoMark?: () => void;
  /** Retired name for `onToggleNoMark`. */
  onToggleAbsent?: () => void;
  className?: string;
}

export declare const MarkRow: React.ComponentType<MarkRowProps>;

/**
 * MarkField — the no-mark control and the mark input on their own, for a marks grid.
 */
export interface MarkFieldProps {
  value?: string;
  state?: MarkState;
  /** The learner's name, for the accessible labels. */
  name?: string;
  size?: "phone" | "desktop";
  /** Show the no-mark control. Default true. */
  showNoMark?: boolean;
  /** Retired name for `showNoMark`. */
  showAbs?: boolean;
  disabled?: boolean;
  onChange?: (value: string) => void;
  onToggleNoMark?: () => void;
  /** Retired name for `onToggleNoMark`. */
  onToggleAbsent?: () => void;
  className?: string;
}

export declare const MarkField: React.ComponentType<MarkFieldProps>;

/**
 * SaveStatus — the status words under a learner's name (Saved, Not saved yet, …).
 */
export interface SaveStatusProps {
  state?: MarkState;
  /** Replaces the default words for the state. */
  label?: string;
  className?: string;
}

export declare const SaveStatus: React.ComponentType<SaveStatusProps>;

/**
 * StatusBanner — a short message about the state of the page: offline, record check, or information.
 */
export interface StatusBannerProps {
  /** `offline` amber, `verified` green, `info` blue. Unknown values fall back to `info`. */
  variant?: "info" | "offline" | "verified";
  /** Bold lead-in, for example "You're offline." */
  title?: string;
  /** A short code shown in monospace, for example a record fingerprint. */
  code?: string;
  /** One control on the right, for example a "Check again" button. */
  action?: React.ReactNode;
  className?: string;
  children?: React.ReactNode;
}

export declare const StatusBanner: React.ComponentType<StatusBannerProps>;

/** One exam set of a term. */
export interface ExamSet {
  id: string;
  /** Full name, for example "Mid Term". */
  name: string;
  /** Short name for the compact (phone) layout, for example "Mid". */
  short?: string;
  /** `released` shows a lock. Unknown values fall back to `open`. */
  status?: "released" | "approving" | "open";
  /** Replaces the default status words. */
  statusLabel?: string;
  /** A short detail beside the status, for example "3 of 4 subjects approved". Not shown when compact. */
  note?: string;
}

/**
 * ExamSetTabs — the exam sets of a term as tabs, each showing its own status.
 */
export interface ExamSetTabsProps {
  sets: ExamSet[];
  /** The id of the selected set. */
  value?: string;
  onChange?: (id: string) => void;
  /** Three equal tabs in one row, for phones. */
  compact?: boolean;
  /** Accessible name of the tab list. */
  label?: string;
  className?: string;
}

export declare const ExamSetTabs: React.ComponentType<ExamSetTabsProps>;

/** One exam set in the end-of-term report mix. */
export interface ReportMixSet {
  id: string;
  name: string;
  /** Short name for the bar. */
  short?: string;
  /** A line under the name, for example "Out of 100". */
  detail?: string;
  /** Whether the set counts on the end-of-term report. */
  on: boolean;
  /** Whole-number percentage. The weights of the sets that are on must total 100. */
  weight?: number | string;
}

/**
 * ReportMix — which exam sets count on the end-of-term report, and by how much.
 */
export interface ReportMixProps {
  sets: ReportMixSet[];
  /** Called with the full, updated list. Without it the control is read-only. */
  onChange?: (sets: ReportMixSet[]) => void;
  className?: string;
}

export declare const ReportMix: React.ComponentType<ReportMixProps>;

/** One entry in a history. */
export interface TimelineEvent {
  /** Sets the marker's shape and colour. Unknown values fall back to `entered`. */
  kind?: "released" | "approved" | "returned" | "changed" | "entered";
  /** What happened, for example "Sent back · Science". */
  title: string;
  /** Who did it and their role, for example "Daniel Otieno · Class teacher". */
  who?: string;
  when?: string;
  /** A plain detail line. */
  detail?: string;
  /** A note someone wrote, shown in a tinted box. */
  note?: string;
  /** An old and new value, for example "57 → 75". */
  change?: string;
}

/**
 * Timeline — who did what and when, newest first.
 */
export interface TimelineProps {
  events: TimelineEvent[];
  className?: string;
}

export declare const Timeline: React.ComponentType<TimelineProps>;

/**
 * LockPill — marks a released, locked record.
 */
export interface LockPillProps {
  className?: string;
  /** Defaults to "Released and locked". */
  children?: React.ReactNode;
}

export declare const LockPill: React.ComponentType<LockPillProps>;

/** DisplayName — a stored name, subject or class label shown in normal case. Display only. Rule V2-1 (proposed). */
export interface DisplayNameProps {
  /** The text to convert. Use this or `children`. */
  value?: string | null;
  className?: string;
  children?: React.ReactNode;
}
export declare const DisplayName: React.ComponentType<DisplayNameProps>;
/** The conversion on its own. Only all-upper or all-lower values change; mixed case is returned as stored. Ordinals stay lower case (3rd). */
export declare function properName(value: string | null | undefined): string;

/** ClassLabel — a class with its stream: "Primary Six · A". Rule V2-7 (proposed). */
export interface ClassLabelProps {
  /** Class name; shown through `properName`. */
  name: string;
  /** Stream letter or name, shown after a middle dot. Leave out when the class has no streams. */
  stream?: string;
  className?: string;
}
export declare const ClassLabel: React.ComponentType<ClassLabelProps>;

/** NotRecorded — says a value was never recorded instead of showing 0. Not for KPI tiles (those use the em dash). Rule V2-6 (proposed). */
export interface NotRecordedProps {
  /** Replaces the default words "Not recorded". */
  children?: React.ReactNode;
  className?: string;
}
export declare const NotRecorded: React.ComponentType<NotRecordedProps>;

/** ActionMenu — one Actions button with every other action inside it. Rule V2-2 (proposed). */
export interface ActionMenuItem {
  label: string;
  /** Renders a link. Without it the item is a button. */
  href?: string;
  onClick?: () => void;
  /** Destructive item: red text. Put it last. */
  danger?: boolean;
  disabled?: boolean;
}
export interface ActionMenuProps {
  /** Button text. Default "Actions". */
  label?: string;
  items?: ActionMenuItem[];
  /** Which edge of the button the menu lines up with. Default "end". */
  align?: "end" | "start";
  className?: string;
}
export declare const ActionMenu: React.ComponentType<ActionMenuProps>;

/** ListGroup — rows under one heading with a count. Rule V2-5 (proposed). */
export interface ListGroupProps {
  title: React.ReactNode;
  /** Shown after the title in brackets, in muted text. */
  count?: number;
  className?: string;
  children?: React.ReactNode;
}
export declare const ListGroup: React.ComponentType<ListGroupProps>;

/** ListRow — one row of a ListGroup. */
export interface ListRowProps {
  title: React.ReactNode;
  /** One muted line under the title. */
  meta?: React.ReactNode;
  /** Makes the title a link (44 px tall target). */
  href?: string;
  className?: string;
  /** Right-hand slot. */
  children?: React.ReactNode;
}
export declare const ListRow: React.ComponentType<ListRowProps>;
