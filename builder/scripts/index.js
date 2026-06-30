import '../styles/style.scss';
import 'jquery';
import { initBookingSingleWidgets } from './booking/single-runtime';
import { initBookingDirectoryWidgets } from './booking/directory-runtime';

jQuery(document).ready(function () {
	initBookingSingleWidgets();
	initBookingDirectoryWidgets();
});
