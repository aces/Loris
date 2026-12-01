import React, {Component} from 'react';
import {withTranslation} from 'react-i18next';
import PropTypes from 'prop-types';
import {
  TextboxElement,
  DateElement,
} from 'jsx/Form';
import {FormModal} from 'Modal';
import LifeCycle from './lifeCycle.js';
import SpecimenForm from './specimenForm.js';
import {clone} from './helpers.js';
import Icon from 'jsx/Icon';

import Swal from 'sweetalert2';

/**
 * React component to display a header.
 */
class Header extends Component {
  /**
   * Render react component
   *
   * @return {JSX}
   */
  render() {
    const {t, options, container, specimen, editable, current} = this.props;
    const updateContainer = () =>
      Promise.resolve(
        this.props.updateContainer(current.container)
      );

    const status = options.container.stati[container.statusId].label;
    const renderActionButton = () => {
      if (status == 'Available'
                && specimen.quantity > 0
                && !specimen.poolId
      ) {
        const openAliquotForm = () => this.props.edit('aliquotForm');
        return (
          <div className='action-button add' onClick={openAliquotForm}>
                +
          </div>
        );
      } else {
        return <div className='action-button disabled'>+</div>;
      }
    };
    const addAliquotForm = () => {
      if (specimen && loris.userHasPermission('biobank_specimen_create')) {
        return (
          <div>
            <div className='action' title={t('Make Aliquots', {ns: 'biobank'})}>
              {renderActionButton()}
            </div>
            <SpecimenForm
              title={t('Add Aliquots', {ns: 'biobank'})}
              parent={[{specimen: specimen, container: container}]}
              options={this.props.options}
              data={this.props.data}
              current={this.props.current}
              increaseCoordinate={this.props.increaseCoordinate}
              show={editable.aliquotForm}
              onClose={this.props.clearAll}
              setSpecimen={this.props.setSpecimen}
              onSubmit={this.props.createSpecimens}
            />
          </div>
        );
      }
    };

    const alterLotNumber = () => {
      if (loris.userHasPermission('biobank_specimen_alter')) {
        return (
          <div
            className='action'
            title={t('Alter Lot Number', {ns: 'biobank'})}
          >
            <span
              style={{color: 'grey'}}
              className='edit-pencil'
              onClick={() => {
                this.props.edit('lotForm');
                this.props.editContainer(this.props.container);
              }}
            >
              <Icon name='pencil'/>
            </span>
          </div>
        );
      }
    };

    const alterExpirationDate = () => {
      if (loris.userHasPermission('biobank_specimen_alter')) {
        return (
          <div
            className='action'
            title={t('Alter Expiration Date', {ns: 'biobank'})}
          >
            <span
              style={{color: 'grey'}}
              className='edit-pencil'
              onClick={() => {
                this.props.edit('expirationForm');
                this.props.editContainer(this.props.container);
              }}
            >
              <Icon name='pencil'/>
            </span>
          </div>
        );
      }
    };

    const lotForm = (
      <FormModal
        title={this.props.t('Edit Lot Number', {ns: 'biobank'})}
        onClose={this.props.clearAll}
        show={editable.lotForm}
        onSubmit={updateContainer}
      >
        <TextboxElement
          name='lotNumber'
          label={this.props.t('Lot Number', {ns: 'biobank'})}
          onUserInput={this.props.setContainer}
          value={current.container.lotNumber}
        />
      </FormModal>
    );

    const expirationForm = (
      <FormModal
        title={this.props.t('Edit Expiration Date', {ns: 'biobank'})}
        onClose={this.props.clearAll}
        show={editable.expirationForm}
        onSubmit={updateContainer}
      >
        <DateElement
          name='expirationDate'
          label={this.props.t('Expiration Date', {ns: 'biobank'})}
          onUserInput={this.props.setContainer}
          value={current.container.expirationDate}
        />
      </FormModal>
    );

    const parentBarcodes = this.props.getParentContainerBarcodes(container);
    const barcodePathDisplay = this.props.getBarcodePathDisplay(parentBarcodes);
    const printBarcode = () => {
      const labelParams = [{
        barcode: specimen.barcode,
        type: options.specimen.types[specimen.typeId].label,
        pscid: specimen.candidatePSCID,
        sampleNumber: specimen.sampleNumber,
      }];
      this.props.printLabel(labelParams)
        .then(() => (Swal.fire(
          t('Print Barcode Number', {ns: 'biobank'})+': ' + container.barcode)
        ));
    };

    return (
      <div className="specimen-header">
        <div className='specimen-title'>
          <div className='barcode'>
            Barcode
            <div className='value'>
              <strong>{container.barcode}</strong>
            </div>
            <span className='barcodePath'>
              Address: {barcodePathDisplay} <br/>
              Lot Number: {container.lotNumber} {alterLotNumber()}<br/>
              Expiration Date: {container.expirationDate}{alterExpirationDate()}
            </span>
            {lotForm}
            {expirationForm}
          </div>
          <div className='action' title={t('Print Barcode', {ns: 'biobank'})}>
            <div className='action-button update' onClick={printBarcode}>
              <Icon name='print' size={20}/>
            </div>
          </div>
          {addAliquotForm()}
          <ContainerCheckout
            container={container}
            current={current}
            editContainer={this.props.editContainer}
            setContainer={this.props.setContainer}
            updateContainer={this.props.updateContainer}
          />
        </div>
        <LifeCycle
          specimen={specimen}
          centers={options.centers}
        />
      </div>
    );
  }
}

// Header.propTypes
Header.propTypes = {
  t: PropTypes.func.isRequired,
  options: PropTypes.shape({
    container: PropTypes.shape({
      stati: PropTypes.arrayOf(
        PropTypes.shape({
          label: PropTypes.string.isRequired,
        })
      ).isRequired,
      types: PropTypes.arrayOf(
        PropTypes.shape({
          label: PropTypes.string.isRequired,
        })
      ).isRequired,
      typesNonPrimary: PropTypes.arrayOf(PropTypes.string).isRequired,
    }).isRequired,
    centers: PropTypes.arrayOf(PropTypes.string).isRequired,
    specimen: PropTypes.shape({
      typeUnits: PropTypes.string,
      types: PropTypes.arrayOf(PropTypes.string),
    }).isRequired,
  }).isRequired,
  container: PropTypes.shape({
    statusId: PropTypes.number.isRequired,
    barcode: PropTypes.string.isRequired,
    lotNumber: PropTypes.string,
    expirationDate: PropTypes.string,
    parentContainerId: PropTypes.number,
    coordinate: PropTypes.string,
  }).isRequired,
  specimen: PropTypes.shape({
    barcode: PropTypes.string,
    candidatePSCID: PropTypes.string,
    sampleNumber: PropTypes.string,
    quantity: PropTypes.number,
    poolId: PropTypes.number,
    typeId: PropTypes.number.isRequired,
  }).isRequired,
  editable: PropTypes.shape({
    aliquotForm: PropTypes.func.isRequired,
    lotForm: PropTypes.func.isRequired,
    expirationForm: PropTypes.func.isRequired,
  }).isRequired,
  current: PropTypes.shape({
    container: PropTypes.shape({
      parentContainerId: PropTypes.number,
      coordinate: PropTypes.string,
      lotNumber: PropTypes.string,
      expirationDate: PropTypes.string,
    }).isRequired,
    specimen: PropTypes.shape({
      typeId: PropTypes.number.isRequired,
    }).isRequired,
  }).isRequired,
  data: PropTypes.obj,
  setContainer: PropTypes.func.isRequired,
  updateContainer: PropTypes.func.isRequired,
  edit: PropTypes.func.isRequired,
  increaseCoordinate: PropTypes.func.isRequired,
  clearAll: PropTypes.func.isRequired,
  setSpecimen: PropTypes.func.isRequired,
  createSpecimens: PropTypes.func.isRequired,
  editContainer: PropTypes.func.isRequired,
  printLabel: PropTypes.func.isRequired,
  getParentContainerBarcodes: PropTypes.func.isRequired,
  getBarcodePathDisplay: PropTypes.func.isRequired,
};

/**
 * Biobank Container Checkout
 *
 * @param  {object} props
 * @return {JSX}
 */
function ContainerCheckout(props) {
  const checkoutContainer = () => {
    const container = clone(props.container);
    container.parentContainerId = null;
    container.coordinate = null;
    props.updateContainer(container);
  };

  return (loris.userHasPermission('biobank_container_update') &&
      props.container.parentContainerId) ? (
      <div className='action'>
        <div
          className='action-button update'
          title={this.props.t('Checkout Container', {ns: 'biobank'})}
          onClick={checkoutContainer}
        >
          <Icon name='share' size={20}/>
        </div>
      </div>
    ) : null;
}

// ContainerCheckout.propTypes
ContainerCheckout.propTypes = {
  t: PropTypes.func.isRequired,
  editContainer: PropTypes.func.isRequired,
  container: PropTypes.shape({
    parentContainerId: PropTypes.number,
  }).isRequired,
  setContainer: PropTypes.func.isRequired,
  updateContainer: PropTypes.func.isRequired,
};

export default withTranslation(['biobank', 'loris'])(Header);
