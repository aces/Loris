import React, {ReactNode} from 'react';
import {useTranslation} from 'react-i18next';
import FieldList from 'jsx/FieldList';
import {Icon} from './icons';
import type {Column, RecordLayout} from './RecordTable';
import './RecordFields.css';

/**
 * A record's fields for the record panel. An overview card comes first: the
 * record's facts large across its top, then its key fields, each label over
 * its value. Each section follows in a card of its own, one label and value
 * a row, under a heading with its icon. Without a layout, every column after
 * the title shows in column order. Columns a layout leaves out follow in a
 * last card.
 *
 * @param props - React props
 * @param props.record - the record
 * @param props.columns - the columns, in order, hidden ones included
 * @param props.title - the name of the column in the panel's title
 * @param props.layout - the table's record layout
 * @param props.cell - renders a column's value for the record
 * @param props.text - gives a column's value for the record as plain text
 */
function RecordFields<R>(props: {
  record: R,
  columns: Column<R>[],
  title?: string,
  layout?: RecordLayout,
  cell: (column: Column<R>, record: R) => ReactNode,
  text: (column: Column<R>, record: R) => string,
}) {
  const {t} = useTranslation(['loris']);
  const {record, columns, layout, cell} = props;

  const byName = new Map(columns.map((c) => [c.name, c]));
  const placed = new Set([props.title]);
  /**
   * Takes the named columns not yet placed, in the order named
   *
   * @param names - the columns' names
   */
  const take = (names: (string | undefined)[]) => names
    .map((name) => name === undefined ? undefined : byName.get(name))
    .filter((c): c is Column<R> => !!c && !placed.has(c.name))
    .map((column) => {
      placed.add(column.name);
      return column;
    });
  /**
   * The label and value pairs for some columns
   *
   * @param list - the columns
   */
  const fieldsOf = (list: Column<R>[]) => list.map((column) => ({
    name: column.name,
    label: column.label,
    value: cell(column, record),
  }));

  /**
   * A column's short form of its value, with the full value on hover, for
   * the overview's narrow cells
   *
   * @param column - the column
   */
  const shortOf = (column: Column<R>): ReactNode => {
    const short = column.short?.(record);
    return short
      ? <span title={props.text(column, record)}>{short}</span>
      : null;
  };

  const facts = take(layout?.facts || []);
  const keyNames = (layout?.key || []).map(
    (k) => typeof k === 'string' ? {name: k, wide: false} : k
  );
  const wide = new Set(keyNames.filter((k) => k.wide).map((k) => k.name));
  const key = take(keyNames.map((k) => k.name));

  const sections = (layout?.sections || []).map((section, i) => {
    const [steps] = take([section.steps]);
    const [count] = take([section.count]);
    return {
      name: 'section-' + i,
      label: section.label,
      icon: section.icon,
      steps: steps ? stepsOf(steps.value(record)) : [],
      count: count ? props.text(count, record) : '',
      fields: fieldsOf(take(section.fields)),
    };
  });
  const rest = fieldsOf(take(columns.map((c) => c.name)));
  if (rest.length > 0) {
    sections.push({
      name: 'rest',
      label: layout?.sections ? t('More fields') : '',
      icon: undefined,
      steps: [],
      count: '',
      fields: rest,
    });
  }

  return (
    <div className="rt-record-fields">
      {(facts.length > 0 || key.length > 0) && (
        <div className="rt-record-card rt-record-overview">
          {facts.length > 0 && (
            <dl
              className="rt-record-facts"
              style={{
                gridTemplateColumns: `repeat(${facts.length}, minmax(0, 1fr))`,
              }}
            >
              {facts.map((column) => (
                <div key={column.name}>
                  <dt>{column.label}</dt>
                  <dd className={column.type === 'id' ? 'rt-mono' : ''}>
                    {shortOf(column) || props.text(column, record) || '—'}
                  </dd>
                </div>
              ))}
            </dl>
          )}
          {key.length > 0 && (
            <dl className="rt-record-key">
              {key.map((column) => (
                <div
                  key={column.name}
                  className={wide.has(column.name) ? 'rt-record-key-wide' : ''}
                >
                  <dt>{column.label}</dt>
                  <dd>{shortOf(column) || cell(column, record)}</dd>
                </div>
              ))}
            </dl>
          )}
        </div>
      )}
      {sections.filter((s) => s.fields.length > 0 || s.steps.length > 0)
        .map((section) => (
          <section key={section.name} className="rt-record-card">
            {section.label && (
              <h4 className="rt-record-card-head">
                {section.icon && <Icon name={section.icon} />}
                {section.label}
                {section.count && (
                  <span className="rt-record-card-count">{section.count}</span>
                )}
              </h4>
            )}
            {section.steps.length > 0 && (
              <ol className="rt-steps">
                {section.steps.map((step, i) => (
                  <li key={i} className="rt-step"><span>{step}</span></li>
                ))}
              </ol>
            )}
            {section.fields.length > 0 && (
              <div className="rt-record-card-fields">
                <FieldList fields={section.fields} />
              </div>
            )}
          </section>
        ))}
    </div>
  );
}

/**
 * Splits a list value, such as a candidate's visits, into its steps in order
 *
 * @param value - an array, or a comma-separated string
 */
function stepsOf(value: unknown): string[] {
  if (value === null || value === undefined || value === '') {
    return [];
  }
  const items = Array.isArray(value) ? value : String(value).split(',');
  return items.map((item) => String(item).trim()).filter((item) => item);
}

export default RecordFields;
