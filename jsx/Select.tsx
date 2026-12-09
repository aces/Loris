import React, {useState, useRef, useEffect, useMemo} from 'react';
import {useTranslation} from 'react-i18next';
import useFloatingPanel from './useFloatingPanel';
import Icon from './Icon';
import './Select.css';

type OptionGroup = {
    label: string,
    options: string[],
};

// A list this short is read at a glance, so it has no search box.
const SEARCH_MIN = 8;

/**
 * A selection shown as a dropdown over a searchable list of checkboxes, with
 * buttons to select or clear it. The trigger names the first few values and
 * counts the rest.
 *
 * Rows can be marked by dragging or shift clicking, which marks the run
 * between them without changing the selection. While a run is marked the
 * buttons act on it rather than on the whole list.
 *
 * This is the unwrapped control, with no label or form row around it.
 * SelectElement renders it inside the usual form layout.
 *
 * @param props - React props
 * @param props.options - Selectable values, keyed by value
 * @param props.value - The currently selected values
 * @param props.onChange - Callback given the new list of values
 * @param props.groups - Ordered groups. Options no
 *                       group names are listed after
 *                       them.
 * @param props.disabledOptions - Values that cannot be changed
 * @param props.label - Names the control, and rises onto the
 *                      top edge once something is selected
 * @param props.placeholder - Shown when nothing is selected
 * @param props.display - "names" (the default), "tags",
 *                        "count", or "label" for a button
 *                        that shows its label alone
 * @param props.maxVisible - How many values to name before
 *                           counting the rest, default 5
 * @param props.badge - Rendered at the right of the
 *                      trigger
 * @param props.footer - Rendered at the foot of the
 *                       open panel
 * @param props.searchPlaceholder - Placeholder for the search box
 * @param props.selectLabel - Label for the select button
 * @param props.deselectLabel - Label for the deselect button
 * @param props.emptyMessage - Shown when the search matches nothing
 * @param props.disabled - Disables the trigger
 * @param props.multiple - Whether more than one option can be
 *                         held, default true. A single
 *                         selection uses radios and closes
 *                         on choosing.
 * @param props.mono - Sets the options in the monospace, for
 *                     identifiers
 * @param props.name - Name given to the checkbox inputs
 * @param props.appearance - "field" (the default), or
 *                           "button" for a quiet button
 *                           naming the label and the
 *                           selection, for toolbars
 * @param props.icon - Shown before the label in the
 *                     button appearance
 * @param props.iconOnly - In the button appearance, shows the
 *                         icon alone, with the label as its
 *                         name and tooltip
 * @param props.clearable - Show a control inside the field
 *                          that clears it once it holds a
 *                          selection
 * @param props.clearLabel - Accessible name for the clear
 *                           control
 * @param props.counts - Gives, when the panel opens, how
 *                       many results each option would
 *                       leave. Each row shows its count,
 *                       and a row with none is muted.
 * @returns - The dropdown
 */
function Select(props: {
    options: {[value: string]: string},
    value: string[],
    onChange: (values: string[]) => void,
    groups?: OptionGroup[],
    disabledOptions?: string[],
    label?: string,
    placeholder?: string,
    display?: 'names' | 'tags' | 'count' | 'label',
    maxVisible?: number,
    badge?: React.ReactNode,
    footer?: React.ReactNode,
    searchPlaceholder?: string,
    selectLabel?: string,
    deselectLabel?: string,
    emptyMessage?: string,
    disabled?: boolean,
    multiple?: boolean,
    mono?: boolean,
    name?: string,
    clearable?: boolean,
    clearLabel?: string,
    appearance?: 'field' | 'button',
    icon?: React.ReactNode,
    iconOnly?: boolean,
    counts?: () => {[value: string]: number},
}): React.ReactElement {
  const {t} = useTranslation();
  const [open, setOpen] = useState<boolean>(false);
  // Counted once each time the panel opens, or the counts change.
  const counts = useMemo(
    () => open && props.counts ? props.counts() : null,
    [open, props.counts]
  );
  const [filter, setFilter] = useState<string>('');
  const [marked, setMarked] = useState<string[]>([]);
  const anchor = useRef<string|null>(null);
  const dragging = useRef<boolean>(false);
  const dragged = useRef<boolean>(false);
  const list = useRef<HTMLDivElement>(null);
  const pointerY = useRef<number>(0);
  const autoScroll = useRef<number|null>(null);
  const wrapper = useRef<HTMLDivElement>(null);
  const search = useRef<HTMLInputElement>(null);
  const panelBox = useRef<HTMLDivElement>(null);
  const place = useFloatingPanel(
    wrapper,
    panelBox,
    open,
    props.appearance === 'button' ? 'end' : 'start'
  );

  useEffect(() => {
    if (!open) {
      return;
    }
    /**
     * Close the panel when a click lands outside of it
     *
     * @param e - The click
     */
    const onDocumentClick = (e: MouseEvent) => {
      if (wrapper.current && !wrapper.current.contains(e.target as Node)) {
        setOpen(false);
      }
    };
    /**
     * Close the panel on escape
     *
     * @param e - The keypress
     */
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        setOpen(false);
      }
    };
    /**
     * Stop marking when the pointer is released
     */
    const onMouseUp = () => {
      dragging.current = false;
      if (autoScroll.current !== null) {
        cancelAnimationFrame(autoScroll.current);
        autoScroll.current = null;
      }
    };
    /**
     * Remember where the pointer is so the list can scroll towards it
     *
     * @param e - The movement
     */
    const onMouseMove = (e: MouseEvent) => {
      pointerY.current = e.clientY;
    };
    document.addEventListener('mousedown', onDocumentClick);
    document.addEventListener('keydown', onKey);
    document.addEventListener('mouseup', onMouseUp);
    document.addEventListener('mousemove', onMouseMove);
    return () => {
      document.removeEventListener('mousedown', onDocumentClick);
      document.removeEventListener('keydown', onKey);
      document.removeEventListener('mouseup', onMouseUp);
      document.removeEventListener('mousemove', onMouseMove);
      if (autoScroll.current !== null) {
        cancelAnimationFrame(autoScroll.current);
        autoScroll.current = null;
      }
    };
  }, [open]);

  useEffect(() => {
    if (open) {
      (search.current || panelBox.current?.querySelector('input'))?.focus();
    }
    if (!open) {
      setFilter('');
      setMarked([]);
      anchor.current = null;
    }
  }, [open]);

  const all = Object.keys(props.options);
  const selected = new Set(props.value);
  const locked = new Set(props.disabledOptions || []);
  const maxVisible = props.maxVisible === undefined ? 5 : props.maxVisible;
  const multiple = props.multiple !== false;
  const searchable = all.length > SEARCH_MIN;
  /**
   * The label shown for an option
   *
   * @param option - The option's value
   * @returns - Its label, or the value when it has none
   */
  const labelOf = (option: string) => props.options[option] || option;

  /**
   * Apply a new selection, leaving disabled values as they were
   *
   * @param next - The values that should now be selected
   */
  const commit = (next: Set<string>) => {
    all.forEach((option) => {
      if (!locked.has(option)) {
        return;
      }
      if (selected.has(option)) {
        next.add(option);
      } else {
        next.delete(option);
      }
    });
    props.onChange(all.filter((option) => next.has(option)));
  };

  /**
   * Test an option against the search box
   *
   * @param option - The option to test
   * @returns - true if it should be listed
   */
  const matches = (option: string) => {
    const needle = filter.toLowerCase();
    return labelOf(option).toLowerCase().includes(needle)
        || option.toLowerCase().includes(needle);
  };

  const grouped: OptionGroup[] = [];
  if (props.groups) {
    const claimed = new Set<string>();
    props.groups.forEach((group) => {
      group.options.forEach((el) => claimed.add(el));
      const options = group.options.filter(matches);
      if (options.length > 0) {
        grouped.push({label: group.label, options: options});
      }
    });
    const rest = all.filter((el) => !claimed.has(el) && matches(el));
    if (rest.length > 0) {
      grouped.push({label: '', options: rest});
    }
  } else {
    const shown = all.filter(matches);
    if (shown.length > 0) {
      grouped.push({label: '', options: shown});
    }
  }

  // The options in the order they appear on screen, which is the order a
  // marked run follows.
  const listed: string[] = [];
  grouped.forEach((group) => listed.push(...group.options));

  /**
   * Mark every row between the anchor and the given one
   *
   * @param option - The row the run ends on
   */
  const markRunTo = (option: string) => {
    if (anchor.current === null) {
      return;
    }
    const from = listed.indexOf(anchor.current);
    const to = listed.indexOf(option);
    if (from === -1 || to === -1) {
      return;
    }
    const run = listed.slice(Math.min(from, to), Math.max(from, to) + 1);
    setMarked(run.filter((el) => !locked.has(el)));
  };

  /**
   * Handle a click on a row. Shift marks the run and ctrl or command marks the
   * single row, neither changing the selection. A plain click toggles.
   *
   * @param option - The row that was clicked
   * @param e - The click
   */
  const onRowClick = (option: string, e: React.MouseEvent) => {
    if (locked.has(option) || !multiple) {
      return;
    }
    if (dragged.current) {
      // The click that ends a drag should not also toggle the last row.
      e.preventDefault();
      dragged.current = false;
      return;
    }
    if (e.shiftKey && anchor.current !== null) {
      e.preventDefault();
      markRunTo(option);
      return;
    }
    if (e.ctrlKey || e.metaKey) {
      e.preventDefault();
      anchor.current = option;
      setMarked((prev) => prev.includes(option) ?
        prev.filter((el) => el !== option) :
        [...prev, option]);
      return;
    }
    anchor.current = option;
    if (marked.length > 0) {
      setMarked([]);
    }
  };

  /**
   * Scroll the list while a drag is held near its top or bottom edge.
   */
  const scrollTowardsPointer = () => {
    if (!dragging.current || list.current === null) {
      autoScroll.current = null;
      return;
    }
    const box = list.current.getBoundingClientRect();
    const zone = 24;
    const speed = 12;
    if (pointerY.current > box.bottom - zone) {
      list.current.scrollTop += speed;
    } else if (pointerY.current < box.top + zone) {
      list.current.scrollTop -= speed;
    }
    autoScroll.current = requestAnimationFrame(scrollTowardsPointer);
  };

  /**
   * Begin marking a run by dragging down the list
   *
   * @param option - The row the drag started on
   * @param e - The mousedown
   */
  const onRowMouseDown = (option: string, e: React.MouseEvent) => {
    if (locked.has(option) || !multiple
        || e.shiftKey || e.ctrlKey || e.metaKey
    ) {
      return;
    }
    dragging.current = true;
    dragged.current = false;
    anchor.current = option;
    pointerY.current = e.clientY;
    if (autoScroll.current === null) {
      autoScroll.current = requestAnimationFrame(scrollTowardsPointer);
    }
  };

  /**
   * Extend the run while the pointer is held down
   *
   * @param option - The row the pointer moved onto
   */
  const onRowMouseEnter = (option: string) => {
    if (!dragging.current || locked.has(option)) {
      return;
    }
    if (option !== anchor.current) {
      dragged.current = true;
    }
    markRunTo(option);
  };

  /**
   * Add or remove a single value from the selection
   *
   * @param option - The value that was clicked
   */
  const toggle = (option: string) => {
    if (!multiple) {
      props.onChange([option]);
      setOpen(false);
      return;
    }
    const next = new Set(selected);
    if (next.has(option)) {
      next.delete(option);
    } else {
      next.add(option);
    }
    commit(next);
  };

  /**
   * Select the marked run, or everything when nothing is marked
   */
  const selectTarget = () => {
    const next = new Set(selected);
    (marked.length > 0 ? marked : all).forEach((el) => next.add(el));
    commit(next);
    setMarked([]);
  };

  /**
   * Deselect the marked run, or everything when nothing is marked
   */
  const deselectTarget = () => {
    const next = new Set(selected);
    (marked.length > 0 ? marked : all).forEach((el) => next.delete(el));
    commit(next);
    setMarked([]);
  };

  /**
   * Render what the trigger shows for the current selection
   *
   * @returns - The trigger contents
   */
  const renderSelection = () => {
    if (selected.size === 0) {
      return <span className="loris-select-placeholder">
        {props.label ? '' : (props.placeholder || '')}
      </span>;
    }
    if (multiple && selected.size === all.length) {
      return <span className="loris-select-count">
        {t('All ({{total}})', {ns: 'loris', total: all.length})}
      </span>;
    }
    if (props.display === 'count') {
      return <span className="loris-select-count">
        {t('{{selected}} of {{total}}', {
          ns: 'loris', selected: selected.size, total: all.length,
        })}
      </span>;
    }
    const shown = props.value.slice(0, maxVisible);
    const hidden = selected.size - shown.length;
    const names = shown.map(labelOf);
    if (props.display === 'tags') {
      return <span className="loris-select-tags">
        {shown.map((option, i) => (
          <span key={option} className="loris-select-tag">{names[i]}</span>
        ))}
        {hidden > 0 ?
          <span className="loris-select-tag muted">{'+' + hidden}</span> :
          null}
      </span>;
    }
    return <span className="loris-select-names">
      {names.join(', ')}
      {hidden > 0 ?
        <span className="loris-select-count">
          {' ' + t('+{{hidden}} more', {ns: 'loris', hidden})}
        </span> :
        null}
    </span>;
  };

  /**
   * Render a single checkbox row
   *
   * @param option - The option to render
   * @returns - The row
   */
  const optionRow = (option: string) => {
    const count = counts ? counts[option] ?? 0 : null;
    let className = 'loris-select-option';
    if (count === 0 && !selected.has(option)) {
      className += ' empty';
    }
    if (locked.has(option)) {
      className += ' disabled';
    }
    if (marked.includes(option)) {
      className += ' marked';
    }
    if (!multiple && selected.has(option)) {
      className += ' chosen';
    }
    return (
      <label key={option}
        className={className}
        onMouseDown={(e) => onRowMouseDown(option, e)}
        onMouseEnter={() => onRowMouseEnter(option)}
        onClick={(e) => onRowClick(option, e)}>
        <input type={multiple ? 'checkbox' : 'radio'}
          name={props.name}
          value={option}
          disabled={locked.has(option)}
          checked={selected.has(option)}
          onChange={() => toggle(option)} />
        {props.options[option]}
        {count === null ? null :
          <span className="loris-select-option-count">
            {count.toLocaleString()}
          </span>}
      </label>
    );
  };

  // The buttons take the run's colour while one is marked, since they are what
  // consumes it.
  const aimed = marked.length > 0 ? ' targeted' : '';
  const selectText = marked.length > 0 ?
    t('Select {{marked}}', {ns: 'loris', marked: marked.length}) :
    (props.selectLabel || t('Select all', {ns: 'loris'}));
  const deselectText = marked.length > 0 ?
    t('Deselect {{marked}}', {ns: 'loris', marked: marked.length}) :
    (props.deselectLabel || t('Deselect all', {ns: 'loris'}));

  let panel = null;
  if (open) {
    panel = <div ref={panelBox} className="loris-select-panel" style={place}>
      {searchable ? <div className="loris-select-controls">
        <input ref={search}
          className="loris-select-search"
          type="text"
          placeholder={props.searchPlaceholder || t('Search', {ns: 'loris'})}
          value={filter}
          onChange={(e) => setFilter(e.target.value)} />
      </div> : null}
      <div className="loris-select-list" ref={list}>
        {grouped.length === 0 ?
          <div className="loris-select-empty">
            {props.emptyMessage || t('No options', {ns: 'loris'})}
          </div> :
          grouped.map((group) => (
            <div key={group.label}>
              {group.label === '' ? null :
                <div className="loris-select-group">{group.label}</div>}
              {group.options.map(optionRow)}
            </div>
          ))}
      </div>
      {multiple ? <div className="loris-select-counts">
        <span>
          {t('{{selected}} of {{total}} selected', {
            ns: 'loris', selected: selected.size, total: all.length,
          })}
        </span>
        <span className="loris-select-bulk">
          <button type="button"
            className={'loris-select-link' + aimed}
            onClick={selectTarget}>
            {selectText}
          </button>
          <button type="button"
            className={'loris-select-link' + aimed}
            onClick={deselectTarget}>
            {deselectText}
          </button>
        </span>
      </div> : null}
      {props.footer ?
        <div className="loris-select-footer">{props.footer}</div> : null}
    </div>;
  }

  const canClear = props.clearable && !props.disabled && selected.size > 0;
  const chosen = multiple && selected.size === all.length ?
    '' :
    props.value.map(labelOf).join(', ');
  if (props.appearance === 'button') {
    return (
      <div ref={wrapper}
        className={'loris-select as-button'
          + (props.iconOnly ? ' icon-only' : '')
          + (open ? ' open' : '')}>
        <button type="button"
          className="loris-button quiet loris-select-button"
          disabled={props.disabled}
          title={props.label}
          aria-expanded={open}
          aria-haspopup="true"
          onClick={() => setOpen(!open)}>
          {props.icon}
          {props.label ?
            <span className="loris-select-button-label">{props.label}</span> :
            null}
          {props.iconOnly ? null : <>
            {props.display === 'label' ? null :
              <span className="loris-select-button-value">
                {renderSelection()}
              </span>}
            <Icon name="chevronDown" className="loris-select-caret" />
          </>}
        </button>
        {panel}
      </div>
    );
  }
  return (
    <div ref={wrapper}
      data-name={props.name}
      className={'loris-select'
        + (props.mono ? ' mono' : '')
        + (open ? ' open' : '')
        + (canClear ? ' has-clear' : '')}>
      {props.label ?
        <fieldset className="loris-select-outline" aria-hidden="true">
          <legend className={selected.size > 0 || open ? '' : 'closed'}>
            <span>{props.label}</span>
          </legend>
        </fieldset> :
        null}
      <button type="button"
        className="loris-select-trigger"
        title={chosen || undefined}
        disabled={props.disabled}
        aria-expanded={open}
        aria-haspopup="true"
        onClick={() => setOpen(!open)}>
        {props.label ?
          <span className={'loris-select-label'
            + (selected.size > 0 || open ? ' raised' : '')}>
            {props.label}
          </span> :
          null}
        <span className="loris-select-value">
          {renderSelection()}
        </span>
        <span className="loris-select-indicators">
          {props.badge}
          <Icon name="chevronDown" className="loris-select-caret" />
        </span>
      </button>
      {canClear ?
        <button type="button"
          className="loris-field-clear"
          aria-label={props.clearLabel || t('Clear', {ns: 'loris'})}
          title={props.clearLabel || t('Clear', {ns: 'loris'})}
          onClick={() => props.onChange([])}>
          <Icon name="close" />
        </button> :
        null}
      {panel}
    </div>
  );
}

export default Select;
