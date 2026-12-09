/*
 *  The following component is for saved queries dropdown
 *  which appears in the tab bar of the base component.
 */
import React, {useEffect, useState} from 'react';
import PropTypes from 'prop-types';
import swal from 'sweetalert2';

const ManageSavedQueryFilters = (props) => {
  const [content, setContent] = useState(null);

  useEffect(() => {
    let filterItem;
    let filter = props.filterItem;
    if (filter.activeOperator) {
      let children = filter.children.map((element, key) => {
        return <ManageSavedQueryFilters
          filterItem={element}
        />;
      });
      let logicOp = filter.activeOperator === 1
        ? 'OR'
        : 'AND';
      setContent(
        <li>
          <span>{logicOp}</span>
          <ul className='savedQueryTree'>
            {children}
          </ul>
        </li>
      );
    } else {
      filter = props.filterItem;
      if (filter.instrument) {
        let operator;
        switch (filter.operator) {
        case 'equal':
          operator = '=';
          break;
        case 'notEqual':
          operator = '!=';
          break;
        case 'lessThanEqual':
          operator = '<=';
          break;
        case 'greaterThanEqual':
          operator = '>=';
          break;
        default:
          operator = filter.operator;
          break;
        }
        filterItem = (
          <span>{filter.instrument},
            {filter.field} {operator} {filter.value}</span>
        );
      } else {
        filterItem = (
          <span>{filter.Field} {filter.Operator} {filter.Value}</span>
        );
      }
    }
    setContent(
      <li>{filterItem}</li>
    );
  }, []);

  return content;
};

const ManageSavedQueryRow = ({
  Name = null,
  Query = {
    Fields: [],
  },
  ...props
}) => {
  const [fieldsVisible, setFields] = useState(null);
  const [filtersVisible, setFilters] = useState(null);
  /**
   *
   */
  function publicquerydelete() {
    const id = Query['_id'];
    swal.fire({
      title: 'Are you sure?',
      text: 'You won\'t be able to revert this!',
      type: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#3085d6',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Yes, delete it!',
    }).then((result) => {
      if (result.value) {
        let deleteurl = loris.BaseURL +
              '/AjaxHelper.php?Module=dqt&script=DeleteDoc.php&DocID='
              + encodeURIComponent(id);
        fetch(deleteurl, {
          cache: 'no-cache',
          credentials: 'same-origin',
        }).then((resp) => {
          if (resp.status == 200) {
            swal.fire('delete Successful!', '', 'success');
          } else {
            swal.fire('delete Not Successful!', '', 'error');
          }
        }).then(()=>{
          location.reload();
        });
      }
    });
  }
  useEffect(() => {
    let fields = [];
    let filters = [];
    if (Query.Fields && Array.isArray(Query.Fields)) {
      for (let i = 0; i < Query.Fields.length; i += 1) {
        fields.push(<li key={i}>{Query.Fields[i]}</li>);
      }
    } else if (Query.Fields) {
      for (let instrument in Query.Fields) {
        if (Query.Fields.hasOwnProperty(instrument)) {
          for (let field in Query.Fields[instrument]) {
            if (Query.Fields[instrument].hasOwnProperty(field)) {
              if (Query.Fields[instrument].hasOwnProperty(field)
                && field !== 'allVisits'
              ) {
                fields.push(
                  <li key={instrument + field + '_shared'}>
                    {instrument},{field}
                  </li>
                );
              }
            }
          }
        }
      }
    }

    if (fields.length === 0) {
      fields.push(<li key={'no_fields_defined'}>No fields defined</li>);
    }

    if (Query.Conditions) {
      let operator;
      let filter;
      if (Query.Conditions.activeOperator) {
        if (Query.Conditions.children) {
          if (Query.Conditions.activeOperator === '0') {
            operator = (<span>AND</span>);
          } else {
            operator = (<span>OR</span>);
          }
          filter = Query.Conditions.children.map((element, key) => {
            return (
              <ManageSavedQueryFilters
                key={key}
                filterItem={element}
              />
            );
          });
        } else {
          operator = (<span>No filters defined</span>);
        }
      } else {
        if (Query.Conditions.length === 0) {
          operator = (<span>No filters defined</span>);
        } else {
          operator = (<span>AND</span>);
          filter = Query.Conditions.map((element, key) => {
            return (
              <ManageSavedQueryFilters
                key={key}
                filterItem={element}
              />
            );
          });
        }
      }
      filters = (
        <div className='tree'>
          <ul className='firstUL savedQueryTree'>
            <li>
              {operator}
              <ul className='savedQueryTree'>
                {filter}
              </ul>
            </li>
          </ul>
        </div>
      );
    }
    if (!filters) {
      filters = (<strong>No filters defined</strong>);
    }
    setFilters(filters);
    setFields(fields);
  }, []);
  let docName = Query.Meta['name'];
  let docAuthor = docName.substring(0, docName.lastIndexOf(':'));
  let btn = '';
  if (props.author == docAuthor) {
    btn = (
      <button className='btn btn-danger'
             onClick={()=> { // eslint-disable-line
                      publicquerydelete(); // eslint-disable-line
                           } // eslint-disable-line
             } // eslint-disable-line
      >
            delete
      </button>
    );
  }
  return (
    <tr>
      <td>
        <div className={'tableNamesCell'}>
          {Name}
        </div>
      </td>
      <td>
        <div className={'tableFieldsCell'}>
          <ul>{fieldsVisible}</ul>
        </div>
      </td>
      <td>
        <div className={'tableFiltersCell'}>
          {filtersVisible}
        </div>
      </td>
      <td>
        <div className={'tableNameCell'}>
          {btn}
        </div>
      </td>
    </tr>
  );
};

ManageSavedQueryRow.propTypes = {
  Name: PropTypes.object,
  Query: PropTypes.object,
  author: PropTypes.string,
};

const SavedQueriesList = ({
  queryDetails = {},
  queriesLoaded = false,
  ...props
}) => {
  const loadQuery = (queryName) => {
    // Loads in the selected query
    props.onSelectQuery(
      queryDetails[queryName].Fields,
      queryDetails[queryName].Conditions
    );
  };
  if (queriesLoaded === false) {
    return null;
  }

  // Renders the html for the component
  let queryRows = [];
  if (queriesLoaded && props.globalQueries) {
    for (let i = 0; i < props.globalQueries.length; i += 1) {
      let query = queryDetails[props.globalQueries[i]];
      let name = 'Unnamed Query: ' + props.globalQueries[i];
      if (query.Meta.name) {
        name = query.Meta.name;
      }
      const queryName = (
        <a href='#' onClick={() => loadQuery(props.globalQueries[i])}>
          {name}
        </a>
      );
      queryRows.push(
        <ManageSavedQueryRow key={name}
          Name={queryName}
          Query={query}
          author={props.author}
        />
      );
    }
  } else {
    queryRows.push(
      <tr key='loading'>
        <td colSpan='3'>Loading saved query details</td>
      </tr>
    );
  }

  return (
    <>
      <h2 style={{
        color: 'rgb(10, 53, 114)',
        textAlign: 'center',
        paddingTop: '0',
      }}>Shared Saved Queries</h2>
      <table className='table table-hover table-primary
       table-bordered colm-freeze'>
        <thead>
          <tr key='info' className='info'>
            <th>Query Name</th>
            <th>Fields</th>
            <th>Filters</th>
            <th>Delete</th>
          </tr>
        </thead>
        <tbody>
          {queryRows}
        </tbody>
      </table>
    </>
  );
};
SavedQueriesList.propTypes = {
  queryDetails: PropTypes.object,
  queriesLoaded: PropTypes.bool,
  onSelectQuery: PropTypes.func,
  globalQueries: PropTypes.array,
  author: PropTypes.string,
};

export default SavedQueriesList;

