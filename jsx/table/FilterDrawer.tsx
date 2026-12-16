import React, {ReactNode} from 'react';
import {useTranslation} from 'react-i18next';
import Button from 'jsx/Button';
import Select from 'jsx/Select';
import Textbox from 'jsx/Textbox';
import DateRange from 'jsx/DateRange';
import Toggle from 'jsx/Toggle';
import {Icon, IconName} from './icons';
import type {Column, ColumnFilter, RecordLayout} from './RecordTable';
import type {TableState} from './useTableState';

/**
 * The filters for a table's side panel: one control per filterable column,
 * each filling the panel's width. With a record layout, the filters fall into
 * the same cards as the record's fields, under the same headings, so a
 * filter sits where its field shows on the record.
 *
 * @param props - React props
 * @param props.name - the table's name
 * @param props.columns - the table's columns
 * @param props.state - the table's state
 * @param props.layout - the table's record layout
 */
function FilterDrawer<R>(props: {
  name: string,
  columns: Column<R>[],
  state: TableState<R>,
  layout?: RecordLayout,
}) {
  const {t} = useTranslation(['loris']);
  const {name, columns} = props;
  const {filters, setFilter, countOptions} = props.state;

  /**
   * Counts what each option of a column's filter would leave, for its menu
   *
   * @param column - the filtered column
   */
  const optionCounts = (column: Column<R>) => () => {
    const counts = countOptions(column);
    return Object.fromEntries(Object.keys(column.filter?.options || {})
      .map((option) => [option, counts.get(option.toLowerCase()) || 0]));
  };

  /**
   * Renders the control that edits a column's filter
   *
   * @param column - the filtered column
   */
  const filterControl = (column: Column<R>): ReactNode => {
    const filter = column.filter as ColumnFilter;
    const value = filters[column.name]?.value;
    switch (filter.type) {
    case 'multiselect':
      return <Select
        name={column.name}
        label={column.label}
        clearable
        clearLabel={t('Clear {{label}}', {label: column.label})}
        options={filter.options || {}}
        value={Array.isArray(value) ? value : []}
        display={column.tag ? 'tags' : 'names'}
        maxVisible={1}
        counts={optionCounts(column)}
        onChange={(values) => setFilter(column, values)}
      />;
    case 'select':
      return <Select
        name={column.name}
        label={column.label}
        multiple={false}
        clearable
        clearLabel={t('Clear {{label}}', {label: column.label})}
        options={filter.options || {}}
        value={value ? [value] : []}
        counts={optionCounts(column)}
        onChange={(values) => setFilter(column, values[0] || '')}
      />;
    case 'date-range':
      return <DateRange
        name={column.name}
        label={column.label}
        clearable
        value={value || {}}
        placeholder={t('Any date')}
        clearLabel={t('Clear {{label}}', {label: column.label})}
        resetLabel={t('Clear')}
        onChange={(range) => setFilter(column, range)}
      />;
    case 'checkbox':
      return <Toggle
        display="checkbox"
        name={`${name}_filter_${column.name}`}
        label={column.label}
        checked={value === true}
        onChange={(checked) => setFilter(column, checked ? true : '')}
      />;
    default:
      return <Textbox
        name={column.name}
        label={column.label}
        clearable
        clearLabel={t('Clear {{label}}', {label: column.label})}
        value={value || ''}
        onChange={(text) => setFilter(column, text)}
      />;
    }
  };

  const filterColumns = columns.filter((c) => c.filter);
  if (filterColumns.length === 0) {
    return null;
  }

  // The record's overview comes first, under the heading of the section that
  // joins it, then each other section; filters the layout leaves out follow
  // in a last card.
  const layout = props.layout;
  const groups: {label?: string, icon?: IconName, names: string[]}[] = [];
  if (layout) {
    const joined = (layout.sections || []).find((s) => s.withOverview);
    groups.push({
      label: joined?.label,
      icon: joined?.icon,
      names: [
        layout.title || '',
        ...(layout.facts || []),
        ...(layout.key || []).map((k) => typeof k === 'string' ? k : k.name),
        ...(joined?.fields || []),
      ],
    });
    for (const section of layout.sections || []) {
      if (section === joined) {
        continue;
      }
      groups.push({
        label: section.label,
        icon: section.icon,
        names: [
          section.steps || '', section.count || '', ...section.fields,
        ],
      });
    }
  }
  const grouped = new Set(groups.flatMap((g) => g.names));
  groups.push({
    label: groups.length > 0 ? t('More filters') : undefined,
    names: filterColumns.map((c) => c.name).filter((n) => !grouped.has(n)),
  });

  return (
    <div className="rt-filter-groups">
      {groups.map((group, i) => {
        // In the layout's order, as the record shows them.
        const shown = group.names
          .map((n) => filterColumns.find((column) => column.name === n))
          .filter((column): column is Column<R> => !!column);
        if (shown.length === 0) {
          return null;
        }
        return (
          <section key={i} className="rt-filter-card">
            {group.label && (
              <h4 className="rt-record-card-head">
                {group.icon && <Icon name={group.icon} />}
                {group.label}
              </h4>
            )}
            <div className="rt-filter-fields">
              {shown.map((column) => (
                <div
                  key={column.name}
                  className={'rt-filter-field'
                    + (filters[column.name] ? ' rt-filter-field-set' : '')}
                >
                  {filterControl(column)}
                </div>
              ))}
            </div>
          </section>
        );
      })}
    </div>
  );
}

/**
 * The toolbar's Filters button, which shows or folds the filters and counts
 * the ones set
 *
 * @param props - React props
 * @param props.state - the table's state
 * @param props.open - whether the filters are shown
 * @param props.onToggle - shows or folds the filters
 */
export function FiltersButton<R>(props: {
  state: TableState<R>,
  open: boolean,
  onToggle: () => void,
}) {
  const {t} = useTranslation(['loris']);
  const {filters, byName} = props.state;
  const activeCount = Object.keys(filters).filter((k) => byName[k]).length;
  const label = props.open ? t('Hide filters') : t('Show filters');
  return (
    <Button
      display="quiet"
      aria-label={label}
      aria-expanded={props.open}
      onClick={props.onToggle}
    >
      <Icon name="filter" />
      <span className="rt-label" aria-hidden="true">{t('Filters')}</span>
      {activeCount > 0 && <span className="rt-badge">{activeCount}</span>}
    </Button>
  );
}

export default FilterDrawer;
