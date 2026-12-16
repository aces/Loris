import React from 'react';
import {
  ArrowUp, ArrowUpRight, Brain, CalendarDays, Check, ChevronDown, ChevronLeft,
  ChevronRight,
  ChevronUp, ChevronsRight, CircleHelp, Columns3, Download,
  EllipsisVertical, FlaskConical,
  Funnel, IdCard, Layers, MapPin, Plus, Save, Search,
  User, UserPlus, Users, X,
} from 'lucide-react';
import './Icon.css';

const glyphs = {
  add: Plus,
  addPerson: UserPlus,
  calendar: CalendarDays,
  check: Check,
  chevronDown: ChevronDown,
  chevronLeft: ChevronLeft,
  chevronRight: ChevronRight,
  chevronUp: ChevronUp,
  close: X,
  collapse: ChevronsRight,
  columns: Columns3,
  download: Download,
  expand: ChevronDown,
  filter: Funnel,
  flask: FlaskConical,
  group: Layers,
  help: CircleHelp,
  idCard: IdCard,
  open: ArrowUpRight,
  study: Brain,
  people: Users,
  person: User,
  place: MapPin,
  actions: EllipsisVertical,
  save: Save,
  search: Search,
  sort: ArrowUp,
};

export type IconName = keyof typeof glyphs;

/**
 * An icon from the Lucide set, sized to the text around it and hidden from
 * assistive technology, since the control it sits in carries the label.
 *
 * Icons side by side in one control match in visual weight rather than in
 * size, so an icon that fills its box, such as a cross, is a size smaller
 * than one that fills part of it, such as a chevron.
 *
 * @param props - React props
 * @param props.name - which icon
 * @param props.className - more classes for the icon
 * @returns - The icon
 */
function Icon(props: {name: IconName, className?: string}) {
  const Glyph = glyphs[props.name];
  return (
    <Glyph
      className={'loris-icon' + (props.className ? ' ' + props.className : '')}
      aria-hidden="true"
      focusable="false"
    />
  );
}

export default Icon;
