<?php
/* Copyright (C) 2004-2010 Laurent Destailleur    <eldy@users.sourceforge.net>
 * Copyright (C) 2005-2010 Regis Houssin          <regis.houssin@capnetworks.com>
 * Copyright (C) 2008      Raphael Bertrand       <raphael.bertrand@resultic.fr>
 * Copyright (C) 2010      Juanjo Menent		  <jmenent@2byte.es>
 * Copyright (C) 2011-2021 Philippe Grand		  <philippe.grand@atoo-net.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 59 Temple Place - Suite 330, Boston, MA 02111-1307, USA.
 * or see http://www.gnu.org/
 */

trait UltimateInvoiceHeader
{
	/**
	 *  Show top header of page.
	 *
	 *  @param	TCPDF		&$pdf     		Object PDF
	 *  @param  Object		$object     	Object to show
	 *  @param  int	    	$showaddress    0=no, 1=yes
	 *  @param  Translate	$outputlangs	Object lang for output
	 *  @param	string		$titlekey		Translation key to show as title of document
	 *  @return	void
	 */
	protected function _pagehead(&$pdf, $object, $showaddress, $outputlangs, $titlekey="")
	{
		global $conf, $langs, $db;

		// Translations
		$outputlangs->loadLangs(array("main", "companies", "bills", "propal", "deliveries", "projects", "ultimatepdf@ultimatepdf"));

		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$dashdotted = $conf->global->ULTIMATE_DASH_DOTTED ?? 0;
		$bgcolor = array('170', '212', '255');
		if (!empty($conf->global->ULTIMATE_BGCOLOR_COLOR)) {
			$bgcolor =  html2rgb($conf->global->ULTIMATE_BGCOLOR_COLOR);
		}
		if (!empty($conf->global->ULTIMATE_SENDER_STYLE)) {
			$senderstyle = $conf->global->ULTIMATE_SENDER_STYLE;
		}
		if (!empty($conf->global->ULTIMATE_RECEIPT_STYLE)) {
			$receiptstyle = $conf->global->ULTIMATE_RECEIPT_STYLE;
		}
		if (!empty($conf->global->ULTIMATE_BORDERCOLOR_COLOR)) {
			$bordercolor = html2rgb($conf->global->ULTIMATE_BORDERCOLOR_COLOR);
		}
		$opacity = 0.5;
		if (!empty($conf->global->ULTIMATE_BGCOLOR_OPACITY)) {
			$opacity =  $conf->global->ULTIMATE_BGCOLOR_OPACITY;
		}
		if (!empty($conf->global->ULTIMATE_SET_RADIUS)) {
			$roundradius = $conf->global->ULTIMATE_SET_RADIUS;
		}
		$textcolor = array('25', '25', '25');
		if (!empty($conf->global->ULTIMATE_TEXTCOLOR_COLOR)) {
			$textcolor =  html2rgb($conf->global->ULTIMATE_TEXTCOLOR_COLOR);
		}
		$qrcodecolor = array('25', '25', '25');
		if (!empty($conf->global->ULTIMATE_TEXTCOLOR_COLOR)) {
			$qrcodecolor =  html2rgb($conf->global->ULTIMATE_QRCODECOLOR_COLOR);
		}

		//affiche repere de pliage
		if (!empty($conf->global->MAIN_DISPLAY_INVOICES_FOLD_MARK)) {
			$pdf->Line(0, ($this->page_hauteur) / 3, 3, ($this->page_hauteur) / 3);
		}

		pdf_new_pagehead($pdf, $outputlangs, $this->page_hauteur);

		// Show Draft Watermark
		if ($object->statut == Facture::STATUS_DRAFT && (!empty($conf->global->FACTURE_DRAFT_WATERMARK))) {
			pdf_watermark($pdf, $outputlangs, $this->page_hauteur, $this->page_largeur, 'mm', $conf->global->FACTURE_DRAFT_WATERMARK);
		}

		//Print content
		$pdf->SetTextColorArray($textcolor);
		$pdf->SetFont('', 'B', $default_font_size + 3);

		$posy = $this->marge_haute;
		$tab_width = $this->page_largeur - $this->marge_gauche - $this->marge_droite;

		$pdf->SetXY($this->marge_gauche, $posy);

		// Other Logo
		$id = $conf->global->ULTIMATE_DESIGN ?? '';
		$upload_dir	= $conf->ultimatepdf->dir_output . '/otherlogo/' . $id . '/';
		$filearray = dol_dir_list($upload_dir, "files", 0, '', '(\.meta|_preview.*\.png)$', 'name', 0, 1);
		$otherlogo = !empty($filearray[0]['name']) ? $upload_dir.$filearray[0]['name'] : '';

		if (!empty($conf->global->ULTIMATE_DESIGN) && !empty($filearray[0]['relativename']) && is_readable($otherlogo) && !empty($filearray) && $conf->global->PDF_DISABLE_ULTIMATE_OTHERLOGO_FILE == 0) {
			$logo_height = max(pdf_getUltimateHeightForOtherLogo($otherlogo, true), 20);
			$pdf->Image($otherlogo, $this->marge_gauche, $posy, 0, $logo_height);	// width=0 (auto)
		// Logo from company
		} elseif (empty($conf->global->PDF_DISABLE_MYCOMPANY_LOGO)) {
			if ($this->emetteur->logo) {
				$logodir = $conf->mycompany->dir_output;
				if (!empty($conf->mycompany->multidir_output[$object->entity])) $logodir = $conf->mycompany->multidir_output[$object->entity];
				if (empty($conf->global->MAIN_PDF_USE_LARGE_LOGO)) {
					$logo = $logodir . '/logos/thumbs/' . $this->emetteur->logo_small;
				} else {
					$logo = $logodir . '/logos/' . $this->emetteur->logo;
				}
				if (is_readable($logo)) {
					$logo_height = max(pdf_getUltimateHeightForLogo($logo, true), 20);
					$pdf->Image($logo, $this->marge_gauche, $posy, 0, $logo_height);	// width=0 (auto)
				} else {
					$pdf->SetTextColor(200, 0, 0);
					$pdf->SetFont('', 'B', $default_font_size - 2);
					$pdf->RoundedRect($this->marge_gauche, $this->marge_haute, 100, 20, $roundradius, $round_corner = '1111', $senderstyle, $this->border_style, $bgcolor);
					$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorLogoFileNotFound", $logo), 0, 'L');
					$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorGoToGlobalSetup"), 0, 'L');
				}
			}
		} else {
			$pdf->RoundedRect($this->marge_gauche, $this->marge_haute, 90, 20, $roundradius, $round_corner = '1111', $senderstyle, $this->border_style, $bgcolor);
			$pdf->SetFont('', 'B', $default_font_size + 3);
			$text =  !empty($conf->global->ULTIMATE_PDF_ALIAS_COMPANY) ? $conf->global->ULTIMATE_PDF_ALIAS_COMPANY : $this->emetteur->name;
			$pdf->MultiCell(90, 8, $outputlangs->convToOutputCharset($text), 0, 'C');
			$logo_height = 20;
		}

		//Display Thirdparty barcode at top
		if (!empty($conf->global->ULTIMATEPDF_GENERATE_INVOICES_WITH_TOP_BARCODE)) {
			$result = $object->thirdparty->fetch_barcode();
			$barcode = $object->thirdparty->barcode;
			$posxbarcode = $this->page_largeur * 2 / 3;
			$posybarcode = $posy - $this->marge_haute;
			$pdf->SetXY($posxbarcode, $posy - $this->marge_haute);
			$styleBc = array(
				'position' => '',
				'align' => 'R',
				'stretch' => false,
				'fitwidth' => true,
				'cellfitalign' => '',
				'border' => false,
				'hpadding' => 'auto',
				'vpadding' => 'auto',
				'fgcolor' => array(0, 0, 0),
				'bgcolor' => false, //array(255,255,255),
				'text' => true,
				'font' => 'helvetica',
				'fontsize' => 8,
				'stretchtext' => 4
			);
			if ($barcode <= 0) {
				if (empty($this->messageErrBarcodeSet)) {
					setEventMessages($outputlangs->trans("BarCodeDataForThirdpartyMissing"), null, 'errors');
					$this->messageErrBarcodeSet = true;
				}
			} else {
				// barcode_type_code
				$pdf->write1DBarcode($barcode, $object->thirdparty->barcode_type_code, $posxbarcode, $posybarcode, '', 14, 0.4, $styleBc, 'R');
			}
		}

		if ($logo_height <= 30) {
			$heightQRcode = $logo_height;
		} else {
			$heightQRcode = 30;
		}
		$posxQRcode = $this->marge_gauche + $tab_width / 2;
		// set style for QR-code
		$styleQr = array(
			'border' => false,
			'vpadding' => 'auto',
			'hpadding' => 'auto',
			'fgcolor' => $qrcodecolor,
			'bgcolor' => false, //array(255,255,255)
			'module_width' => 1, // width of a single module in points
			'module_height' => 1 // height of a single module in points
		);

		// QR-code
		if (!empty($conf->global->ULTIMATEPDF_GENERATE_INVOICES_WITH_TOP_QRCODE)) {
			$code = pdf_codeContents();
			$pdf->write2DBarcode($code, 'QRCODE,L', $posxQRcode, $posy, $heightQRcode, $heightQRcode, $styleQr, 'N');
		}
		// My Company QR-code
		if (!empty($conf->global->ULTIMATEPDF_GENERATE_INVOICES_WITH_MYCOMP_QRCODE)) {
			$code = pdf_mycompCodeContents();
			$pdf->write2DBarcode($code, 'QRCODE,L', $posxQRcode, $posy, $heightQRcode, $heightQRcode, $styleQr, 'N');
		}

		if (!empty($conf->global->ULTIMATEPDF_GENERATE_INVOICES_WITH_TOP_QRCODE) || !empty($conf->global->ULTIMATEPDF_GENERATE_INVOICES_WITH_MYCOMP_QRCODE)) {
			$rightSideWidth = $tab_width / 2 - $heightQRcode;
			$posx = $this->marge_gauche + $tab_width / 2 + $heightQRcode;
		} else {
			$rightSideWidth = $tab_width / 2;
			$posx = $this->marge_gauche + $tab_width / 2 ;
		}

		$pdf->SetFont('', 'B', $default_font_size + 3);
		$pdf->SetXY($posx, $posy);
		$pdf->SetTextColorArray($textcolor);

		// Example using extrafields for new title of document : complementary attribute should be named newtitle.
		$title_key = (empty($object->array_options['options_newtitle'])) ? '' : ($object->array_options['options_newtitle']);
		$extrafields = new ExtraFields($this->db);
		$extralabels = $extrafields->fetch_name_optionals_label($object->table_element, true);
		if (is_array($extralabels) && key_exists('newtitle', $extralabels) && !empty($title_key)) {
			$titlekey = $extrafields->showOutputField('newtitle', $title_key);
		}
		$title = $outputlangs->transnoentities("Invoice");
		if ($object->type == 1) $title = $outputlangs->transnoentities("InvoiceReplacement");
		if ($object->type == 2) $title = $outputlangs->transnoentities("InvoiceAvoir");
		if ($object->type == 3) $title = $outputlangs->transnoentities("InvoiceDeposit");
		if ($object->type == 4) $title = $outputlangs->transnoentities("InvoiceProFormat");
		if ($this->situationinvoice) {
			$previous = $object->tab_previous_situation_invoice ?? array();
			$lastInvoice = end($previous);
			$object->situation_counter = ($lastInvoice->situation_counter ?? 0) + 1;
			$title = $outputlangs->transnoentities("InvoiceSituation").' '.$outputlangs->convToOutputCharset(" n° ".$object->situation_counter);
		}
		$pdf->writeHTMLCell($rightSideWidth, 3, $posx, $posy, !empty($titlekey) ? $titlekey : $title, 0, 1, false, true, 'R', true);

		$pdf->SetFont('', 'B', $default_font_size + 2);

		$posy = $pdf->getY();
		$pdf->SetXY($posx, $posy);
		$pdf->SetTextColorArray($textcolor);
		$pdf->writeHTMLCell($rightSideWidth, 3, $posx, $posy, $outputlangs->transnoentities("Ref") . " : " . $outputlangs->convToOutputCharset($object->ref), 0, 1, false, true, 'R', true);

		$posy = $pdf->getY();
		$pdf->SetFont('', '', $default_font_size - 1);

		$objectidnext = $object->getIdReplacingInvoice('validated');
		if ($object->type == 0 && $objectidnext) {
			$objectreplacing = new Facture($this->db);
			$objectreplacing->fetch($objectidnext);

			$posy = $pdf->getY();
			$pdf->SetXY($posx, $posy);
			$pdf->SetTextColorArray($textcolor);
			$pdf->writeHTMLCell($rightSideWidth, 3, $posx, $posy, $outputlangs->transnoentities("ReplacementByInvoice") . ' : ' . $outputlangs->convToOutputCharset($objectreplacing->ref), 0, 1, false, true, 'R', true);
		}
		if ($object->type == 1) {
			$objectreplaced = new Facture($this->db);
			$objectreplaced->fetch($object->fk_facture_source);

			$posy = $pdf->getY();
			$pdf->SetXY($posx, $posy);
			$pdf->SetTextColorArray($textcolor);
			$pdf->writeHTMLCell($rightSideWidth, 3, $posx, $posy, $outputlangs->transnoentities("ReplacementInvoice") . ' : ' . $outputlangs->convToOutputCharset($objectreplaced->ref), 0, 1, false, true, 'R', true);
		}
		if ($object->type == 2) {
			$objectreplaced = new Facture($this->db);
			$objectreplaced->fetch($object->fk_facture_source);

			$posy = $pdf->getY();
			$pdf->SetXY($posx, $posy);
			$pdf->SetTextColorArray($textcolor);
			$pdf->writeHTMLCell($rightSideWidth, 3, $posx, $posy, $outputlangs->transnoentities("CorrectionInvoice") . ' : ' . $outputlangs->convToOutputCharset($objectreplaced->ref), 0, 1, false, true, 'R', true);
		}

		// Example using extrafields
		$title_key = (empty($object->array_options['options_codesupplier'])) ? '' : ($object->array_options['options_codesupplier']);
		$extrafields = new ExtraFields($this->db);
		$extralabels = $extrafields->fetch_name_optionals_label($object->table_element, true);
		if (is_array($extralabels) && key_exists('codesupplier', $extralabels) && !empty($title_key)) {
			$title = $extrafields->showOutputField('codesupplier', $title_key);
			$posy = $pdf->getY();
			$pdf->SetXY($posx, $posy);
			$pdf->SetTextColorArray($textcolor);
			$pdf->writeHTMLCell($rightSideWidth, 3, $posx, $posy, $title, 0, 1, false, true, 'R', true);
		}

		$posy = $pdf->GetY();

		if (!empty($conf->global->ULTIMATE_INVOICES_PDF_SHOW_PROJECT)) {
			$object->fetch_projet();
			if (!empty($object->project->ref)) {
				$pdf->SetTextColorArray($textcolor);
				$pdf->SetFont('', 'B', $default_font_size - 1);
				$pdf->SetXY($posx, $posy);
				$pdf->writeHTMLCell($rightSideWidth, 3, $posx, $posy, $outputlangs->transnoentities("RefProject") . " : " . (empty($object->project->title) ? '' : $object->projet->title), 0, 1, false, true, 'R', true);
			}
		}
		if (!empty($conf->global->ULTIMATE_INVOICES_PDF_SHOW_PROJECT_REF)) {
			$object->fetch_projet();
			if (!empty($object->project->ref)) {
				$pdf->SetTextColorArray($textcolor);
				$pdf->SetFont('', 'B', $default_font_size - 1);
				$pdf->SetXY($posx, $posy);
				$pdf->writeHTMLCell($rightSideWidth, 3, $posx, $posy, $outputlangs->transnoentities("RefProject") . " : " . (empty($object->project->ref) ? '' : $object->projet->ref), 0, 1, false, true, 'R', true);
			}
		}

		$posy = $pdf->getY();

		$pdf->SetXY($posx, $posy);

		// Show list of linked objects
		if (empty($conf->global->ULTIMATEPDF_GENERATE_INVOICES_WITH_ALL_SHIPMENTS)) {
			$posy = pdf_writeLinkedObjects($pdf, $object, $outputlangs, $posx, $posy, $rightSideWidth, 3, 'R', $default_font_size);
		} else {
			$linkedobjects = pdf_getLinkedObjects($object, $outputlangs);

			if (!empty($linkedobjects)) {
				foreach ($linkedobjects as $linkedobject) {
					$reftoshow = $linkedobject["ref_value"];
					$reftoshow = trim(strstr($reftoshow, '(', true));
					$datevalue = $linkedobject["date_value"];
				}
			}
			if (!empty($reftoshow)) {
				$pdf->SetFont('', '', $default_font_size - 2);
				$pdf->writeHTMLCell($rightSideWidth, 3, $posx, $posy, $outputlangs->transnoentities("RefOrder") . " : " . $outputlangs->transnoentities($reftoshow).' / '.$outputlangs->transnoentities($datevalue), 0, 1, false, true, 'R', true);

				$sql = "SELECT co.rowid, co.ref FROM " . MAIN_DB_PREFIX . "commande as co WHERE co.ref ='$reftoshow'";
				$resql = $this->db->query($sql);

				if ($resql) {
					$num = $this->db->num_rows($resql);
					$i = 0;
					$commande = new Commande($this->db);
					while ($i < $num) {
						$obj = $this->db->fetch_object($resql);
						$commande->fetch($obj->rowid);

						$i++;
					}
				}
			}
			if ($commande > 0) {
				$posy = pdf_writeLinkedObjects($pdf, $commande, $outputlangs, $posx, $posy, $rightSideWidth, 3, 'R', $default_font_size);
			}
		}

		$posy = $pdf->getY();

		if ($showaddress) {
			// Customer and Sender properties
			$carac_emetteur = '';
			// Add internal contact of invoice if defined
			$arrayidcontact = $object->getIdContact('internal', 'SALESREPFOLL');
			if (count($arrayidcontact) > 0) {
				$object->fetch_user($arrayidcontact[0]);
				$labelbeforecontactname = ($outputlangs->transnoentities("FromContactName") != 'FromContactName' ? $outputlangs->transnoentities("FromContactName") : $outputlangs->transnoentities("Name"));
				$carac_emetteur .= ($carac_emetteur ? "\n" : '') . $labelbeforecontactname . " " . $outputlangs->convToOutputCharset($object->user->getFullName($outputlangs)) . "\n<br>" . $object->user->email . "\n<br>";
			}
			// Sender properties
			$carac_emetteur .= pdf_element_build_address($outputlangs, $this->emetteur, $object->thirdparty, '', 0, 'source', $object);

			// Show sender
			$posy = $logo_height + $this->marge_haute + 4;
			$posx = $this->marge_gauche;
			if ((($conf->global->ULTIMATE_PDF_INVOICE_ADDALSOTARGETDETAILS ?? 0) == 1) || (!empty($conf->global->MAIN_INFO_SOCIETE_NOTE) && !empty($this->emetteur->note_private)) || (!empty($conf->global->MAIN_INFO_TVAINTRA) && !empty($this->emetteur->tva_intra))) {
				$hautcadre = 48;
			} else {
				$hautcadre = 40;
			}
			$widthrecbox = $conf->global->ULTIMATE_WIDTH_RECBOX;
			if (!empty($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT) && ($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT != "no")) $posx = $this->page_largeur - $this->marge_droite - $widthrecbox;

			if ($roundradius == 0) {
				$roundradius = 0.1; //RoundedRect don't support $roundradius to be 0
			}
			$this->border_style = array('width' => 0.2, 'cap' => 'butt', 'join' => 'miter', 'dash' => $dashdotted, 'color' => $bordercolor);
			// Show sender frame
			$pdf->SetTextColorArray($textcolor);
			$pdf->SetFont('', '', $default_font_size - 2);
			$pdf->SetAlpha($opacity);
			$pdf->RoundedRect($posx, $posy, $widthrecbox, $hautcadre, $roundradius, $round_corner = '1111', $senderstyle, $this->border_style, $bgcolor);
			$pdf->SetAlpha(1);

			// Show sender name
			$pdf->SetXY($posx + 2, $posy + 3);
			$pdf->SetFont('', 'B', $default_font_size - 1);
			if (!empty($conf->global->ULTIMATE_PDF_ALIAS_COMPANY)) {
				$pdf->MultiCell($widthrecbox - 5, 4, $outputlangs->convToOutputCharset($conf->global->ULTIMATE_PDF_ALIAS_COMPANY), 0, 'L');
			} else {
				$pdf->MultiCell($widthrecbox - 5, 4, $outputlangs->convToOutputCharset($this->emetteur->name), 0, 'L');
			}

			$posy = $pdf->getY();

			// Show sender information
			$pdf->SetXY($posx + 2, $posy);
			$pdf->SetFont('', '', $default_font_size - 1);
			$pdf->writeHTMLCell($widthrecbox - 5, 4, $posx + 2, $posy, $carac_emetteur, 0, 2, 0, true, 'L', true);
			$posy = $pdf->getY();

			// Show private note from societe
			if (!empty($conf->global->MAIN_INFO_SOCIETE_NOTE) && !empty($this->emetteur->note_private)) {
				$pdf->SetFont('', '', $default_font_size - 1);
				$pdf->SetXY($posx + 2, $posy);
				$pdf->writeHTMLCell($widthrecbox - 5, 8, $posx + 2, $posy + 2, dol_string_nohtmltag($this->emetteur->note_private), 0, 1, 0, true, 'L', true);
			}

			// If BILLING and SHIPPING contact defined, we use it
			if ($object->getIdContact('external', 'BILLING') && $object->getIdContact('external', 'SHIPPING')) {
				// If BILLING contact defined on invoice, we use it
				$usecontact = false;
				$arrayidcontact = $object->getIdContact('external', 'BILLING');
				if (count($arrayidcontact) > 0) {
					$usecontact = true;
					$result = $object->fetch_contact($arrayidcontact[0]);
				}

				// Recipient name
				// On peut utiliser le nom de la societe du contact
				if ($usecontact && ($object->contact->fk_soc != $object->thirdparty->id && (!isset($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT) || !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)))) {
					$thirdparty = $object->contact;
				} else {
					$thirdparty = $object->thirdparty;
				}

				$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

				// Recipient address
				$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $thirdparty, $object->contact, $usecontact, 'target', $object, true);

				// Show recipient
				$widthrecboxrecipient = $tab_width - $conf->global->ULTIMATE_WIDTH_RECBOX;
				if ($conf->global->ULTIMATE_CONTACT_ADDRESS_BLOCKS_OVER == 1) {

					$posy = $logo_height + $this->marge_haute + 4;
					$posx = $this->page_largeur - $this->marge_droite - $widthrecboxrecipient;
					if (!empty($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT) && ($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT != "no")) $posx = $this->marge_gauche;

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show invoice address
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient, $hautcadre * 0.5, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx + 2, $posy - 0.5);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $outputlangs->transnoentities("BillAddress"), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);

					// If SHIPPING contact defined on invoice, we use it
					$usecontact = false;
					$arrayidcontact = $object->getIdContact('external', 'SHIPPING');

					if (count($arrayidcontact) > 0) {
						$usecontact = true;
						$result = $object->fetch_contact($arrayidcontact[0]);
					}

					// On peut utiliser le nom de la societe du contact
					if ($usecontact && !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)) {
						$thirdparty = $object->contact;
					} else {
						$thirdparty = $object->thirdparty;
					}

					$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

					$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $object->thirdparty, ($usecontact ? $object->contact : ''), $usecontact, 'target', $object, true);

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show shipping address
					$posy = $logo_height + $this->marge_haute + 4;
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy + $hautcadre * 0.5, $widthrecboxrecipient, $hautcadre * 0.5, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx + 2, $posy - 0.5 + $hautcadre * 0.5);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $outputlangs->transnoentities("DeliveryAddress"), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2 + $hautcadre * 0.5);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);
				} else {
					$posy = $logo_height + $this->marge_haute + 4;
					$posx = $this->page_largeur - $this->marge_droite - $widthrecboxrecipient;
					if (!empty($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT) && ($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT != "no")) $posx = $this->marge_gauche;

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show invoice address
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient, $hautcadre, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx - $widthrecboxrecipient / 2, $posy - 4);
					$pdf->MultiCell($widthrecboxrecipient, 4, $outputlangs->transnoentities("BillAddress"), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient / 2 - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient / 2 - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);

					// If SHIPPING contact defined on invoice, we use it
					$usecontact = false;
					$arrayidcontact = $object->getIdContact('external', 'SHIPPING');

					if (count($arrayidcontact) > 0) {
						$usecontact = true;
						$result = $object->fetch_contact($arrayidcontact[0]);
					}

					// On peut utiliser le nom de la societe du contact
					if ($usecontact && !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)) {
						$thirdparty = $object->contact;
					} else {
						$thirdparty = $object->thirdparty;
					}

					$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

					$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $object->thirdparty, ($usecontact ? $object->contact : ''), $usecontact, 'target', $object, false);

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show shipping address
					$posy = $logo_height + $this->marge_haute + 4;
					$posx = $posx + $widthrecboxrecipient / 2;
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient / 2, $hautcadre, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx - $widthrecboxrecipient / 2, $posy - 4);
					$pdf->MultiCell($widthrecboxrecipient, 4, $outputlangs->transnoentities("DeliveryAddress"), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient / 2 - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient / 2 - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);
				}
			}
			// If SERVICE and SHIPPING contact defined, we use it
			elseif ($object->getIdContact('external', 'SERVICE') && $object->getIdContact('external', 'SHIPPING')) {
				// If SERVICE contact defined on invoice, we use it
				$usecontact = false;
				$arrayidcontact = $object->getIdContact('external', 'SERVICE');
				if (count($arrayidcontact) > 0) {
					$usecontact = true;
					$result = $object->fetch_contact($arrayidcontact[0]);
				}

				// Recipient name
				// On peut utiliser le nom de la societe du contact
				if ($usecontact && ($object->contact->fk_soc != $object->thirdparty->id && (!isset($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT) || !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)))) {
					$thirdparty = $object->contact;
				} else {
					$thirdparty = $object->thirdparty;
				}

				$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

				// Recipient address
				$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $object->thirdparty, ($usecontact ? $object->contact : ''), $usecontact, 'target', $object, true);

				// Show recipient
				$widthrecboxrecipient = $tab_width - $conf->global->ULTIMATE_WIDTH_RECBOX - 2;
				if ($conf->global->ULTIMATE_CONTACT_ADDRESS_BLOCKS_OVER == 1) {
					$posy = $logo_height + $this->marge_haute + 4;
					$posx = $this->page_largeur - $this->marge_droite - $widthrecboxrecipient;
					if (!empty($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT) && ($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT != "no")) $posx = $this->marge_gauche;

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show invoice SERVICE address
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient, $hautcadre * 0.5, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx + 2, $posy - 0.5);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $outputlangs->transnoentities("TypeContact_facture_external_SERVICE"), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);

					// If SHIPPING contact defined on invoice, we use it
					$usecontact = false;
					$arrayidcontact = $object->getIdContact('external', 'SHIPPING');

					if (count($arrayidcontact) > 0) {
						$usecontact = true;
						$result = $object->fetch_contact($arrayidcontact[0]);
					}

					// On peut utiliser le nom de la societe du contact
					if ($usecontact && !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)) {
						$thirdparty = $object->contact;
					} else {
						$thirdparty = $object->thirdparty;
					}

					$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

					$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $object->thirdparty, ($usecontact ? $object->contact : ''), $usecontact, 'target', $object, true);

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show shipping address
					$posy = $logo_height + $this->marge_haute + 4;
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy + $hautcadre * 0.5, $widthrecboxrecipient, $hautcadre * 0.5, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx + 2, $posy - 0.5 + $hautcadre * 0.5);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $outputlangs->transnoentities("DeliveryAddress"), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2 + $hautcadre * 0.5);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);
				} else {
					$posy = $logo_height + $this->marge_haute + 4;
					$posx = $this->page_largeur - $this->marge_droite - $widthrecboxrecipient;
					if (!empty($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT) && ($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT != "no")) $posx = $this->marge_gauche;

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show invoice address
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient / 2, $hautcadre, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx - $widthrecboxrecipient / 2, $posy - 4);
					$pdf->MultiCell($widthrecboxrecipient, 4, $outputlangs->transnoentities("TypeContact_facture_external_SERVICE"), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient / 2 - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient / 2 - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);

					// If SHIPPING contact defined on invoice, we use it
					$usecontact = false;
					$arrayidcontact = $object->getIdContact('external', 'SHIPPING');

					if (count($arrayidcontact) > 0) {
						$usecontact = true;
						$result = $object->fetch_contact($arrayidcontact[0]);
					}

					// On peut utiliser le nom de la societe du contact
					if ($usecontact && !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)) {
						$thirdparty = $object->contact;
					} else {
						$thirdparty = $object->thirdparty;
					}

					$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

					$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $thirdparty, $object->contact, $usecontact, 'target', $object);

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show shipping address
					$posy = $logo_height + $this->marge_haute + 4;
					$posx = $posx + $widthrecboxrecipient / 2;
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient / 2, $hautcadre, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx - $widthrecboxrecipient / 2, $posy - 4);
					$pdf->MultiCell($widthrecboxrecipient, 4, $outputlangs->transnoentities("DeliveryAddress"), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient / 2 - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient / 2 - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);
				}
			}
			// If SERVICE and BILLING contact defined, we use it
			elseif ($object->getIdContact('external', 'SERVICE') && $object->getIdContact('external', 'BILLING')) {
				// If SERVICE contact defined on invoice, we use it
				$usecontact = false;
				$arrayidcontact = $object->getIdContact('external', 'SERVICE');
				if (count($arrayidcontact) > 0) {
					$usecontact = true;
					$result = $object->fetch_contact($arrayidcontact[0]);
				}

				// Recipient name
				// On peut utiliser le nom de la societe du contact
				if ($usecontact && ($object->contact->fk_soc != $object->thirdparty->id && (!isset($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT) || !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)))) {
					$thirdparty = $object->contact;
				} else {
					$thirdparty = $object->thirdparty;
				}

				$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

				// Recipient address
				$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $thirdparty, $object->contact, $usecontact, 'target', $object, true);

				// Show recipient
				$widthrecboxrecipient = $tab_width - $conf->global->ULTIMATE_WIDTH_RECBOX - 2;
				if ($conf->global->ULTIMATE_CONTACT_ADDRESS_BLOCKS_OVER == 1) {
					$posy = $logo_height + $this->marge_haute + 4;
					$posx = $this->page_largeur - $this->marge_droite - $widthrecboxrecipient;
					if (!empty($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT) && ($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT != "no")) $posx = $this->marge_gauche;

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show facture_external_SERVICE address
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient, $hautcadre * 0.5, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx + 2, $posy - 0.5);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $outputlangs->transnoentities("TypeContact_facture_external_SERVICE"), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);

					// If BILLING contact defined on invoice, we use it
					$usecontact = false;
					$arrayidcontact = $object->getIdContact('external', 'BILLING');

					if (count($arrayidcontact) > 0) {
						$usecontact = true;
						$result = $object->fetch_contact($arrayidcontact[0]);
					}

					// On peut utiliser le nom de la societe du contact
					if ($usecontact && !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)) {
						$thirdparty = $object->contact;
					} else {
						$thirdparty = $object->thirdparty;
					}

					$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

					$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $object->thirdparty, ($usecontact ? $object->contact : ''), $usecontact, 'target', $object, true);

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show billing address
					$posy = $logo_height + $this->marge_haute + 4;
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy + $hautcadre * 0.5, $widthrecboxrecipient, $hautcadre * 0.5, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx + 2, $posy - 0.5 + $hautcadre * 0.5);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4,  $outputlangs->transnoentities("BillAddress"), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2 + $hautcadre * 0.5);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);
				} else {
					$posy = $logo_height + $this->marge_haute + 4;
					$posx = $this->page_largeur - $this->marge_droite - $widthrecboxrecipient;
					if (!empty($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT) && ($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT != "no")) $posx = $this->marge_gauche;

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show invoice address
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient / 2, $hautcadre, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx - $widthrecboxrecipient / 2, $posy - 4);
					$pdf->MultiCell($widthrecboxrecipient, 4, dol_trunc($outputlangs->transnoentities("TypeContact_facture_external_SERVICE"), 32), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient / 2 - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient / 2 - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);

					// If BILLING contact defined on invoice, we use it
					$usecontact = false;
					$arrayidcontact = $object->getIdContact('external', 'BILLING');

					if (count($arrayidcontact) > 0) {
						$usecontact = true;
						$result = $object->fetch_contact($arrayidcontact[0]);
					}

					// On peut utiliser le nom de la societe du contact
					if ($usecontact && !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)) {
						$thirdparty = $object->contact;
					} else {
						$thirdparty = $object->thirdparty;
					}

					$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

					$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $thirdparty, $object->contact, $usecontact, 'target', $object, false);

					// Show recipient frame
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 2);

					// Show billing address
					$posy = $logo_height + $this->marge_haute + 4;
					$posx = $posx + $widthrecboxrecipient / 2;
					$pdf->SetAlpha($opacity);
					$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient / 2, $hautcadre, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
					$pdf->SetAlpha(1);
					$pdf->SetXY($posx - $widthrecboxrecipient / 2, $posy - 4);
					$pdf->MultiCell($widthrecboxrecipient, 4, dol_trunc($outputlangs->transnoentities("BillAddress"), 30), 0, 'R');

					// Show recipient name
					$pdf->SetXY($posx + 2, $posy + 2);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell($widthrecboxrecipient - 5, 4, $carac_client_name, 0, 'L');

					$posy = $pdf->getY();

					// Show recipient information
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($posx + 2, $posy);
					$pdf->writeHTMLCell($widthrecboxrecipient / 2 - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);
				}
			} elseif ($object->getIdContact('external', 'BILLING')) {
				// If BILLING contact defined on invoice, we use it
				$usecontact = false;
				$arrayidcontact = $object->getIdContact('external', 'BILLING');
				if (count($arrayidcontact) > 0) {
					$usecontact = true;
					$result = $object->fetch_contact($arrayidcontact[0]);
				}

				// Recipient name
				// On peut utiliser le nom de la societe du contact
				if ($usecontact && !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)) {
					$thirdparty = $object->contact;
				} else {
					$thirdparty = $object->thirdparty;
				}

				$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

				$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $thirdparty, $object->contact, $usecontact, 'target', $object);

				// Show recipient
				$widthrecboxrecipient = $tab_width - $conf->global->ULTIMATE_WIDTH_RECBOX - 2;
				$posy = $logo_height + $this->marge_haute + 4;
				$posx = $this->page_largeur - $this->marge_droite - $widthrecboxrecipient;
				if (!empty($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT) && ($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT != "no")) $posx = $this->marge_gauche;

				// Show recipient frame
				$pdf->SetTextColorArray($textcolor);
				$pdf->SetFont('', '', $default_font_size - 2);

				// Show billing address
				$pdf->SetAlpha($opacity);
				$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient, $hautcadre, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
				$pdf->SetAlpha(1);
				$pdf->SetXY($posx, $posy);
				$pdf->MultiCell($widthrecboxrecipient, 4, $outputlangs->transnoentities("BillAddress"), 0, 'R');

				$posy = $pdf->getY();

				// Show recipient name
				$pdf->SetXY($posx + 2, $posy + 3);
				$pdf->SetFont('', 'B', $default_font_size);
				$pdf->MultiCell($widthrecboxrecipient - 5, 4, $carac_client_name, 0, 'L');

				$posy = $pdf->getY();

				// Show recipient information
				$pdf->SetFont('', '', $default_font_size - 1);
				$pdf->SetXY($posx + 2, $posy);
				$pdf->writeHTMLCell($widthrecboxrecipient - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);
			} elseif ($object->getIdContact('external', 'SHIPPING')) {
				// If SHIPPING contact defined, we use it
				$usecontact = false;
				$arrayidcontact = $object->getIdContact('external', 'SHIPPING');
				if (count($arrayidcontact) > 0) {
					$usecontact = true;
					$result = $object->fetch_contact($arrayidcontact[0]);
				}

				// Recipient name
				// On peut utiliser le nom de la societe du contact
				if ($usecontact && !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)) {
					$thirdparty = $object->contact;
				} else {
					$thirdparty = $object->thirdparty;
				}

				$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

				// Recipient address
				$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $thirdparty, $object->contact, $usecontact, 'target', $object);

				// Show recipient
				$widthrecboxrecipient = $tab_width - $conf->global->ULTIMATE_WIDTH_RECBOX - 2;
				$posy = $logo_height + $this->marge_haute + 4;
				$posx = $this->page_largeur - $this->marge_droite - $widthrecboxrecipient;
				if (!empty($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT) && ($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT != "no")) $posx = $this->marge_gauche;

				// Show recipient frame
				$pdf->SetTextColorArray($textcolor);
				$pdf->SetFont('', '', $default_font_size - 2);

				// Show shipping address
				$pdf->SetAlpha($opacity);
				$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient, $hautcadre, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
				$pdf->SetAlpha(1);
				$pdf->SetXY($posx, $posy - 4);
				$pdf->MultiCell($widthrecboxrecipient, 4, $outputlangs->transnoentities("DeliveryAddress"), 0, 'R');

				// Show recipient name
				$pdf->SetXY($posx + 2, $posy + 3);
				$pdf->SetFont('', 'B', $default_font_size);
				$pdf->MultiCell($widthrecboxrecipient - 5, 4, $carac_client_name, 0, 'L');

				$posy = $pdf->getY();

				// Show recipient information
				$pdf->SetFont('', '', $default_font_size - 1);
				$pdf->SetXY($posx + 2, $posy);
				$pdf->writeHTMLCell($widthrecboxrecipient - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);
			} elseif ($object->getIdContact('external', 'SERVICE')) {
				// If SERVICE contact defined, we use it
				$usecontact = false;
				$arrayidcontact = $object->getIdContact('external', 'SERVICE');
				if (count($arrayidcontact) > 0) {
					$usecontact = true;
					$result = $object->fetch_contact($arrayidcontact[0]);
				}

				// Recipient name
				// On peut utiliser le nom de la societe du contact
				if ($usecontact && !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)) {
					$thirdparty = $object->contact;
				} else {
					$thirdparty = $object->thirdparty;
				}

				$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

				$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $object->thirdparty, ($usecontact ? $object->contact : ''), $usecontact, 'target', $object);

				// Show recipient
				$widthrecboxrecipient = $tab_width - $conf->global->ULTIMATE_WIDTH_RECBOX - 2;
				$posy = $logo_height + $this->marge_haute + 4;
				$posx = $this->page_largeur - $this->marge_droite - $widthrecboxrecipient;
				if (!empty($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT) && ($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT != "no")) $posx = $this->marge_gauche;

				// Show recipient frame
				$pdf->SetTextColorArray($textcolor);
				$pdf->SetFont('', '', $default_font_size - 2);

				// Show facture_external_SERVICE address
				$pdf->SetAlpha($opacity);
				$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient, $hautcadre, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
				$pdf->SetAlpha(1);
				$pdf->SetXY($posx, $posy - 4);
				$pdf->MultiCell($widthrecboxrecipient, 4, $outputlangs->transnoentities("TypeContact_facture_external_SERVICE"), 0, 'R');

				// Show recipient name
				$pdf->SetXY($posx + 2, $posy + 3);
				$pdf->SetFont('', 'B', $default_font_size);
				$pdf->MultiCell($widthrecboxrecipient - 5, 4, $carac_client_name, 0, 'L');

				$posy = $pdf->getY();

				// Show recipient information
				$pdf->SetFont('', '', $default_font_size - 1);
				$pdf->SetXY($posx + 2, $posy);
				$pdf->writeHTMLCell($widthrecboxrecipient - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);
			} else {
				$thirdparty = $object->thirdparty;
				// Recipient name
				$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);
				// Recipient address
				$carac_client = pdf_element_build_address($outputlangs, $this->emetteur, $object->thirdparty, '', 0, 'target', $object);

				// Show recipient
				$widthrecboxrecipient = $tab_width - $conf->global->ULTIMATE_WIDTH_RECBOX - 2;
				$posy = $logo_height + $this->marge_haute + 4;
				$posx = $this->page_largeur - $this->marge_droite - $widthrecboxrecipient;
				if (!empty($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT) && ($conf->global->ULTIMATE_INVERT_SENDER_RECIPIENT != "no")) $posx = $this->marge_gauche;

				// Show recipient frame
				$pdf->SetTextColorArray($textcolor);
				$pdf->SetFont('', '', $default_font_size - 2);

				// Show recipient address
				$pdf->SetXY($posx, $posy - 4);
				$pdf->SetAlpha($opacity);
				$pdf->RoundedRect($posx, $posy, $widthrecboxrecipient, $hautcadre, $roundradius, $round_corner = '1111', $receiptstyle, $this->border_style, $bgcolor);
				$pdf->SetAlpha(1);

				// Show recipient name
				$pdf->SetXY($posx + 2, $posy + 3);
				$pdf->SetFont('', 'B', $default_font_size);
				$pdf->MultiCell($widthrecboxrecipient - 5, 4, $carac_client_name, 0, 'L');

				$posy = $pdf->getY();

				// Show recipient information
				$pdf->SetFont('', '', $default_font_size - 1);
				$pdf->SetXY($posx + 2, $posy);
				$pdf->writeHTMLCell($widthrecboxrecipient - 5, 4, $posx + 2, $posy, $carac_client, 0, 2, 0, true, 'L', true);
			}

			// Other informations
			$pdf->SetFillColor(255, 255, 255);

			// Date facturation
			$width = $tab_width / 5 - 1.5;
			$RoundedRectHeight = $this->marge_haute + $logo_height + $hautcadre + 6;
			$pdf->SetAlpha($opacity);
			$pdf->RoundedRect($this->marge_gauche, $RoundedRectHeight, $width, 6, $roundradius, $round_corner = '1001', 'FD', $this->border_style, $bgcolor);
			$pdf->SetAlpha(1);
			$pdf->SetFont('', 'B', $default_font_size - 2);
			$pdf->SetXY($this->marge_gauche, $RoundedRectHeight);
			$pdf->SetTextColorArray($textcolor);
			$pdf->MultiCell($width, 5, $outputlangs->transnoentities("DateInvoice"), 0, 'C', false);

			$pdf->SetFont('', '', $default_font_size - 1);
			$pdf->SetXY($this->marge_gauche, $RoundedRectHeight + 6);
			$pdf->SetTextColorArray($textcolor);
			$pdf->MultiCell($width, 6, dol_print_date($object->date, "day", false, $outputlangs, true), 0, 'C');

			// DateEcheance
			$pdf->SetAlpha($opacity);
			$pdf->RoundedRect($this->marge_gauche + $width + 2, $RoundedRectHeight, $width, 6, $roundradius, $round_corner = '1001', 'FD', $this->border_style, $bgcolor);
			$pdf->SetAlpha(1);
			$pdf->SetFont('', 'B', $default_font_size - 2);
			$pdf->SetXY($this->marge_gauche + $width + 2, $RoundedRectHeight);
			$pdf->SetTextColorArray($textcolor);
			$pdf->MultiCell($width, 5, $outputlangs->transnoentities("DateDue"), 0, 'C', false);

			$pdf->SetFont('', '', $default_font_size - 1);
			$pdf->SetXY($this->marge_gauche + $width + 2, $RoundedRectHeight + 6);
			$pdf->SetTextColorArray($textcolor);
			$pdf->SetFillColor(255, 255, 255);
			$pdf->MultiCell($width, 6, dol_print_date($object->date_lim_reglement, "day", false, $outputlangs, true), 0, 'C');

			// Customer ref
			$pdf->SetAlpha($opacity);
			$pdf->RoundedRect($this->marge_gauche + $width * 2 + 4, $RoundedRectHeight, $width, 6, $roundradius, $round_corner = '1001', 'FD', $this->border_style, $bgcolor);
			$pdf->SetAlpha(1);
			$pdf->SetFont('', 'B', $default_font_size - 2);
			$pdf->SetXY($this->marge_gauche + $width * 2 + 4, $RoundedRectHeight);
			$pdf->SetTextColorArray($textcolor);
			$pdf->MultiCell($width + 2, 5, $outputlangs->transnoentities("RefCustomer"), 0, 'C', false);

			if ($object->ref_client) {
				$pdf->SetFont('', '', $default_font_size - 2);
				$pdf->SetXY($this->marge_gauche + $width * 2 + 4, $RoundedRectHeight + 6);
				$pdf->SetTextColorArray($textcolor);
				$pdf->MultiCell($width, 6, $object->ref_client, '0', 'C');
			} else {
				$pdf->SetFont('', '', $default_font_size - 2);
				$pdf->SetXY($this->marge_gauche + $width * 2 + 4, $RoundedRectHeight + 6);
				$pdf->SetTextColorArray($textcolor);
				$pdf->MultiCell($width, 6, '', '0', 'C');
			}

			// Customer code
			$pdf->SetAlpha($opacity);
			$pdf->RoundedRect($this->marge_gauche + $width * 3 + 6, $RoundedRectHeight, $width, 6, $roundradius, $round_corner = '1001', 'FD', $this->border_style, $bgcolor);
			$pdf->SetAlpha(1);
			$pdf->SetFont('', 'B', $default_font_size - 2);
			$pdf->SetXY($this->marge_gauche + $width * 3 + 6, $RoundedRectHeight);
			$pdf->SetTextColorArray($textcolor);
			$pdf->MultiCell($width, 5, $outputlangs->transnoentities("CustomerCode"), 0, 'C', false);

			if ($object->thirdparty->code_client) {
				$pdf->SetFont('', '', $default_font_size - 2);
				$pdf->SetXY($this->marge_gauche + $width * 3 + 6, $RoundedRectHeight + 6);
				$pdf->SetTextColorArray($textcolor);
				$pdf->MultiCell($width, 6, $outputlangs->transnoentities($object->thirdparty->code_client), '0', 'C');
			} else {
				$pdf->SetFont('', '', $default_font_size - 2);
				$pdf->SetXY($this->marge_gauche + $width * 3 + 6, $RoundedRectHeight + 6);
				$pdf->SetTextColorArray($textcolor);
				$pdf->SetFillColor(255, 255, 255);
				$pdf->MultiCell($width, 6, '', '0', 'C');
			}

			// VAT intra
			$pdf->SetAlpha($opacity);
			$pdf->RoundedRect($this->marge_gauche + $width * 4 + 8, $RoundedRectHeight, $width, 6, $roundradius, $round_corner = '1001', 'FD', $this->border_style, $bgcolor);
			$pdf->SetAlpha(1);
			$pdf->SetFont('', 'B', $default_font_size - 2);
			$pdf->SetXY($this->marge_gauche + $width * 4 + 8, $RoundedRectHeight);
			$pdf->SetTextColorArray($textcolor);
			//$text='<div style="line-height:90%;">'.$outputlangs->transnoentities("VATIntra").'</div>';
			$pdf->writeHTMLCell($width, 5, $this->marge_gauche + $width * 4 + 8, $RoundedRectHeight, $outputlangs->transnoentities("VATNumber"), 0, 0, false, true, 'C', true);
			if (!empty($usecontact) && ($object->contact->socid != $object->thirdparty->id && (!isset($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT) || !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)))) {
				$thirdparty = $object->contact;
				$tvaintra = array();
				$sql = "SELECT tva_intra FROM ".MAIN_DB_PREFIX."societe WHERE rowid =" .$object->contact->socid;
				$resql = $db->query($sql);
				if ($resql) {
					$tva_intra = $db->num_rows($resql);
					$i = 0;
					while ($i < $tva_intra) {
						$i++;
						$row = $db->fetch_row($resql);
						$tvaintra[$i] = $row[0];
					}
				}
				$pdf->SetFont('', '', $default_font_size - 2);
				$pdf->SetXY($this->marge_gauche + $width * 4 + 8, $RoundedRectHeight + 6);
				$pdf->SetTextColorArray($textcolor);
				$pdf->MultiCell($width, 6, $tvaintra[1], '0', 'C');
			} else {
				$thirdparty = $object->thirdparty;
				$pdf->SetFont('', '', $default_font_size - 2);
				$pdf->SetXY($this->marge_gauche + $width * 4 + 8, $RoundedRectHeight + 6);
				$pdf->SetTextColorArray($textcolor);
				$pdf->SetFillColor(255, 255, 255);
				$pdf->MultiCell($width, 6, $object->thirdparty->tva_intra, '0', 'C');
			}
		}

		$pdf->SetTextColorArray($textcolor);
	}
}
