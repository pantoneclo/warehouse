import React, { useEffect, useState } from 'react';
import Form from 'react-bootstrap/Form';
import { connect } from 'react-redux';
import { Col, Row, Table } from 'react-bootstrap-v5';
import { useParams } from 'react-router-dom';
import MasterLayout from '../MasterLayout';
import HeaderTitle from '../header/HeaderTitle';
import TabTitle from '../../shared/tab-title/TabTitle';
import { currencySymbolHendling, getFormattedMessage, placeholderText } from '../../shared/sharedMethod';
import { saleDetailsAction } from '../../store/action/saleDetailsAction';
import { parcelStatusUpdateAction } from '../../store/action/saleDetailsAction';
import { fetchFrontSetting } from '../../store/action/frontSettingAction';
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faEnvelope, faLocationDot, faMobileAlt, faUser } from "@fortawesome/free-solid-svg-icons";
import TopProgressBar from "../../shared/components/loaders/TopProgressBar";
import { use } from 'echarts';
import { getLabelById, countryOptions, getCurrencySymbol } from '../../constants';
import { saleInvoiceAction } from '../../store/action/salePdfAction';

const SaleDetails = (props) => {
    const { saleDetailsAction, saleDetails,parcelStatusUpdateAction, fetchFrontSetting, frontSetting, allConfigData, saleInvoiceAction } = props;
    const { id } = useParams();

    const [parcelStatusUpdate, setParcelStatusUpdate] = useState(
      {}

        );

    useEffect(() => {
        fetchFrontSetting();
    }, []);

    useEffect(() => {
        saleDetailsAction(id);
    }, []);

    console.log({ saleDetails })

    useEffect(() => {
        setParcelStatusUpdate({
            "parcel_number": saleDetails?.shipment?.parcel_number,
            "shipment_id": saleDetails?.shipment?.id,
            "parcel_company_id": saleDetails?.shipment?.parcel_company_id,
            "status": saleDetails?.status,
        });
    }, [saleDetails]);

    const onsubmit =(e)=>{
        e.preventDefault();
        parcelStatusUpdateAction(parcelStatusUpdate)
    }

    const country = saleDetails?.country ? countryOptions.find(c => c.code === saleDetails.country) : null;
    const currencySymbolToUse = country?.currencySymbol || getCurrencySymbol(saleDetails?.currency) || (frontSetting.value && frontSetting.value.currency_symbol) || '';

    return (
        <MasterLayout>
            <TopProgressBar />
            <HeaderTitle
                title={getFormattedMessage('sale.details.title')}
                to='/app/sales'
                onClickPdf={() => saleInvoiceAction(id)}
                pdfBtnLabel={getFormattedMessage('globally.pdf.download.label')}
            />
            <TabTitle title={placeholderText('sale.details.title')} />
            <div className='card'>
                <div className='card-body'>
                    <Form>
                        <div className='row'>
                            <div className='col-12'>
                                <h4 className='font-weight-bold text-center mb-5'>
                                    {getFormattedMessage('sale.detail.invoice.number')} : {saleDetails && saleDetails.order_no}
                                </h4>
                            </div>
                        </div>
                        <Row className='custom-line-height'>
                            <Col md={4}>
                                <h5 className='text-gray-600 bg-light p-4 mb-0 text-uppercase'>{getFormattedMessage('sale.detail.customer.info')}</h5>
                                <div className='p-4'>
                                    <div className='d-flex align-items-center pb-1'>
                                        <FontAwesomeIcon icon={faUser}
                                            className='text-primary me-2 fs-5' />{saleDetails.customer && saleDetails.customer.name}
                                    </div>
                                    <div className='d-flex align-items-center pb-1'>
                                        <FontAwesomeIcon icon={faEnvelope}
                                            className='text-primary me-2 fs-5' />{saleDetails.customer && saleDetails.customer.email}
                                    </div>
                                    <div className='d-flex align-items-center pb-1'>
                                        <FontAwesomeIcon icon={faMobileAlt}
                                            className='text-primary me-2 fs-5' />{saleDetails.customer && saleDetails.customer.phone}
                                    </div>
                                    <div className='d-flex align-items-center'>
                                        <FontAwesomeIcon icon={faLocationDot}
                                            className='text-primary me-2 fs-5' />{saleDetails.customer && saleDetails.customer.address}
                                    </div>
                                </div>
                            </Col>
                            <Col md={4}>
                                <h5 className='text-gray-600 bg-light p-4 mb-0 text-uppercase'>{getFormattedMessage('globally.detail.company.info')}</h5>
                                <div className='p-4'>
                                    <div className='d-flex align-items-center pb-1'>
                                        <FontAwesomeIcon icon={faUser}
                                            className='text-primary me-2 fs-5' />{saleDetails.company_info && saleDetails.company_info.company_name}
                                    </div>
                                    <div className='d-flex align-items-center pb-1'>
                                        <FontAwesomeIcon icon={faEnvelope}
                                            className='text-primary me-2 fs-5' />{saleDetails.company_info && saleDetails.company_info.email}
                                    </div>
                                    <div className='d-flex align-items-center pb-1'>
                                        <FontAwesomeIcon icon={faMobileAlt}
                                            className='text-primary me-2 fs-5' />{saleDetails.company_info && saleDetails.company_info.phone}
                                    </div>
                                    <div className='d-flex align-items-center'>
                                        <FontAwesomeIcon icon={faLocationDot}
                                            className='text-primary me-2 fs-5' />{saleDetails.company_info && saleDetails.company_info.address}
                                    </div>
                                </div>
                            </Col>

                            <Col md={4}>
                                <div className='d-flex justify-between text-gray-600 bg-light align-items-center p-2 mb-0 text-uppercase'>
                                    <h5 className='flex-grow-1'>{getFormattedMessage('globally.parcel.info.title')}</h5>
                                    <div>
                                        <button className='btn btn-primary' disabled={

                                            saleDetails && saleDetails?.shipment?.status_description === 'Delivered' ||
                                            saleDetails && saleDetails.status !== 2
                                        }
                                        onClick={onsubmit}

                                        >Update Parcel status</button>
                                    </div>
                                </div>

                                <div className='p-4'>
                                    <div className='pb-1'>
                                        <span className='me-2'>{getFormattedMessage('pacel.company.label.name')} :</span>
                                        <span>{saleDetails && saleDetails?.shipment?.parcel_company_id ? getLabelById(Number(saleDetails?.shipment?.parcel_company_id)) : ''}</span>
                                    </div>

                                    <div className='pb-1'>
                                        <span className='me-2'>{getFormattedMessage('parcel.number.label')} :</span>
                                        <span>{saleDetails && saleDetails?.shipment?.parcel_number}</span>
                                    </div>

                                    <div className='pb-1'>
                                        <span className='me-2'>{getFormattedMessage('marketplace.label')} :</span>
                                        <span>{saleDetails && saleDetails?.market_place}</span>
                                    </div>

                                    <div className='pb-1'>
                                        <span
                                            className='me-2'>{getFormattedMessage('globally.detail.warehouse')} :</span>
                                        <span>{saleDetails.warehouse && saleDetails.warehouse.name}</span>
                                    </div>
                                    <div className='pb-1'>
                                        <span className='me-2'>{getFormattedMessage('globally.detail.status')} :</span>
                                        {saleDetails && (
                                            saleDetails.status === 1 &&
                                            <span className='badge bg-light-primary'>
                                                <span>{getFormattedMessage("status.filter.received.label")}</span>
                                            </span> ||
                                            saleDetails.status === 2 &&
                                            <span className='badge bg-primary'>
                                                <span>{getFormattedMessage("status.filter.pending.label")}</span>
                                            </span> ||
                                            saleDetails.status === 3 &&
                                            <span className='badge bg-light-warning'>
                                                <span>{getFormattedMessage("status.filter.ordered.label")}</span>
                                            </span> ||
                                            saleDetails.status === 4 &&
                                            <span className='badge bg-light-info'>
                                                <span>{getFormattedMessage("status.filter.ontheway.label")}</span>
                                            </span> ||
                                            saleDetails.status === 5 &&
                                            <span className='badge bg-light-success'>
                                                <span>{getFormattedMessage("status.filter.delivered.label")}</span>
                                            </span> ||
                                            saleDetails.status === 6 &&
                                            <span className='badge bg-light-danger'>
                                                <span>{getFormattedMessage("status.filter.cancelled.label")}</span>
                                            </span> ||
                                            saleDetails.status === 7 &&
                                            <span className='badge bg-light-danger'>
                                                <span>{getFormattedMessage("status.filter.order_failed.label")}</span>
                                            </span> ||
                                            saleDetails.status === 8 &&
                                            <span className='badge bg-light-warning'>
                                                <span>{getFormattedMessage("status.filter.returned.label")}</span>
                                            </span>
                                        )}
                                    </div>
                                    <div>
                                        <span
                                            className='me-2'>{getFormattedMessage('globally.detail.payment.status')} :</span>
                                        {saleDetails && saleDetails.payment_status === 1 &&
                                            <span className='badge bg-light-success'>
                                                <span>Paid</span>
                                            </span> || saleDetails.payment_status === 2 &&
                                            <span className='badge bg-light-warning'>
                                                <span>Unpaid</span>
                                            </span>
                                        }
                                    </div>
                                </div>
                            </Col>
                        </Row>
                        <div className='mt-5'>
                            <h5 className='text-gray-600 bg-light p-4 mb-5 text-uppercase'>{getFormattedMessage('globally.detail.order.summary')}</h5>
                            <Table responsive>
                                <thead>
                                    <tr>
                                        <th className='ps-3'>{getFormattedMessage('globally.detail.product')}</th>
                                        <th className='ps-3'>{getFormattedMessage('Style')}</th>
                                        <th className='ps-3'>{getFormattedMessage('globally.detail.net-unit-price')}</th>
                                        <th className='ps-3'>{getFormattedMessage('globally.detail.quantity')}</th>
                                        <th className='ps-3'>{getFormattedMessage('globally.detail.unit-price')}</th>
                                        <th className='ps-3'>{getFormattedMessage('globally.detail.discount')}</th>
                                        <th className='ps-3'>{getFormattedMessage('globally.detail.tax')}</th>
                                        <th colSpan={2}>{getFormattedMessage('globally.detail.subtotal')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {saleDetails.sale_items && saleDetails.sale_items.map((details, index) => {
                                        return (
                                            <tr key={index} className='align-middle'>
                                                <td className='ps-3'>{details.product && details.product.code} ({details.product && details.product.name})
                                                    <br />
                                                    ({
                                                        details.product && details.product.variant.name})
                                                </td>
                                                <td className='ps-3'>{details.product && details.product.product_abstract.pan_style}</td>
                                                <td>{currencySymbolHendling(allConfigData, currencySymbolToUse, details.net_unit_price)}</td>
                                                <td>{details.quantity}</td>
                                                <td>{currencySymbolHendling(allConfigData, currencySymbolToUse, details.product_price)}</td>
                                                <td>{currencySymbolHendling(allConfigData, currencySymbolToUse, details.discount_amount)}</td>
                                                <td>{currencySymbolHendling(allConfigData, currencySymbolToUse, details.tax_amount)}</td>
                                                <td>{currencySymbolHendling(allConfigData, currencySymbolToUse, details.sub_total)}</td>
                                            </tr>)
                                    })}
                                </tbody>
                            </Table>
                        </div>
                        <div className='col-xxl-5 col-lg-6 col-md-6 col-12 float-end'>
                            <div className='card'>
                                <div className='card-body pt-7 pb-2'>
                                    <div className='table-responsive'>
                                        <table className='table border'>
                                            <tbody>
                                            <tr>
                                                <td className='py-3'>{getFormattedMessage('globally.detail.order.tax')}</td>
                                                <td className='py-3'>
                                                    {currencySymbolHendling(allConfigData, currencySymbolToUse, saleDetails && saleDetails.tax_amount > 0 ? saleDetails.tax_amount : '0.00')} ({saleDetails && parseFloat(saleDetails.tax_rate).toFixed(2)}%) {saleDetails && Number(saleDetails.tax_type) === 2 ? '(Inc)' : '(Exc)'}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td className='py-3'>{getFormattedMessage('globally.detail.discount')}</td>
                                                <td className='py-3'>{currencySymbolHendling(allConfigData, currencySymbolToUse, saleDetails && saleDetails.discount)}</td>
                                            </tr>
                                            <tr>
                                                <td className='py-3'>{getFormattedMessage('purchase.input.cod.label')}</td>
                                                <td className='py-3'>{currencySymbolHendling(allConfigData, currencySymbolToUse, saleDetails && saleDetails.cod)}</td>
                                            </tr>
                                            <tr>
                                                <td className='py-3'>{getFormattedMessage('globally.detail.shipping')}</td>
                                                <td className='py-3'>{currencySymbolHendling(allConfigData, currencySymbolToUse, saleDetails && saleDetails.shipping)}</td>
                                            </tr>
                                            <tr>
                                                <td className='py-3 text-primary'>{getFormattedMessage('globally.detail.grand.total')}</td>
                                                <td className='py-3 text-primary'>
                                                    {currencySymbolHendling(allConfigData, currencySymbolToUse, saleDetails && saleDetails.grand_total)}
                                                </td>
                                            </tr>
                                            {saleDetails?.conversion_rate && (
                                                <tr>
                                                    <td className='py-3 text-muted'>Conversion Rate (to EUR)</td>
                                                    <td className='py-3 text-muted'>{saleDetails.conversion_rate}</td>
                                                </tr>
                                            )}
                                            {saleDetails?.selling_value_eur !== undefined && (
                                                <tr>
                                                    <td className='py-3 fw-bold text-success'>Selling Value (EUR)</td>
                                                    <td className='py-3 fw-bold text-success'>
                                                        €{parseFloat(saleDetails.selling_value_eur || 0).toFixed(2)}
                                                    </td>
                                                </tr>
                                            )}
                                            {saleDetails?.selling_value_usd !== undefined && (
                                                <tr>
                                                    <td className='py-3 fw-bold text-info'>Selling Value (USD)</td>
                                                    <td className='py-3 fw-bold text-info'>
                                                        ${parseFloat(saleDetails.selling_value_usd || 0).toFixed(2)}
                                                    </td>
                                                </tr>
                                            )}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </Form>
                </div>
            </div>
        </MasterLayout>
    )
};

const mapStateToProps = (state) => {
    const {saleDetails, frontSetting, allConfigData} = state;
    return { saleDetails, frontSetting, allConfigData }
};

export default connect(mapStateToProps, { saleDetailsAction,parcelStatusUpdateAction, fetchFrontSetting, saleInvoiceAction })(SaleDetails);
