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

/**
 *	\file       htdocs/custom/ultimatepdf/core/modules/facture/doc/pdf_ultimate_invoice.modules.php
 *	\ingroup    facture
 *	\brief      File of class to generate invoices from pdf_ultimate_invoice model
 */

require_once(DOL_DOCUMENT_ROOT . "/core/modules/facture/modules_facture.php");
require_once(DOL_DOCUMENT_ROOT . "/product/class/product.class.php");
require_once(DOL_DOCUMENT_ROOT . "/core/lib/company.lib.php");
require_once(DOL_DOCUMENT_ROOT . "/core/lib/functions2.lib.php");
require_once(DOL_DOCUMENT_ROOT . "/core/lib/pdf.lib.php");
require_once(DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php');
require_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';
dol_include_once("/ultimatepdf/lib/ultimatepdf.lib.php");
dol_include_once("/ultimatepdf/lib/vendor/autoload.php");

require_once __DIR__.'/invoice/Products.php';
require_once __DIR__.'/invoice/Columns.php';
require_once __DIR__.'/invoice/Header.php';
require_once __DIR__.'/invoice/Footer.php';
require_once __DIR__.'/invoice/Totals.php';
require_once __DIR__.'/invoice/Payments.php';
require_once __DIR__.'/invoice/BillOfExchange.php';

/**
 *	Class to manage PDF invoice pdf_ultimate_invoice template 
 */

class pdf_ultimate_invoice extends ModelePDFFactures
{
	use UltimateInvoiceProducts;
	use UltimateInvoiceColumns;
	use UltimateInvoiceHeader;
	use UltimateInvoiceFooter;
	use UltimateInvoiceTotals;
	use UltimateInvoicePayments;
	use UltimateInvoiceBillOfExchange;

	/**
	 * @var DoliDb Database handler
	 */
	public $db;

	/**
	 * @var int The environment ID when using a multicompany module
	 */
	public $entity;

	/**
	 * @var string model name
	 */
	public $name;

	/**
	 * @var string model description (short text)
	 */
	public $description;

	/**
	 * @var int Save the name of generated file as the main doc when generating a doc with this template
	 */
	public $update_main_doc_field;

	/**
	 * @var string document type
	 */
	public $type;

	/**
	 * @var array() Minimum version of PHP required by module.
	 * e.g.: PHP ≥ 5.6 = array(5, 6)
	 */
	public $phpmin = array(5, 6);

	/**
	 * Dolibarr version of the loaded document
	 * @public string
	 */
	public $version = 'dolibarr';

	/**
	 * @var int page_largeur
	 */
	public $page_largeur;

	/**
	 * @var int page_hauteur
	 */
	public $page_hauteur;

	/**
	 * @var array format
	 */
	public $format;

	/**
	 * @var int marge_gauche
	 */
	public $marge_gauche;

	/**
	 * @var int marge_droite
	 */
	public $marge_droite;

	/**
	 * @var int marge_haute
	 */
	public $marge_haute;

	/**
	 * @var int marge_basse
	 */
	public $marge_basse;

	/**
	 * @var array style
	 */
	public $style;

	/**
	 * @var int roundradius
	 */
	public $roundradius;

	/**
	 * @var string logo_height
	 */
	public $logo_height;

	/**
	 * @var int number column width
	 */
	public $number_width;

	/**
	 * @var int description column width
	 */
	public $desc_width;

	/**
	 * @var int ref column width
	 */
	public $ref_width;

	/**
	 * @var int vat column width
	 */
	public $tva_width;

	/**
	 * @var int up column width
	 */
	public $up_width;

	/**
	 * @var int up after column width
	 */
	public $upafter_width;

	/**
	 * @var int qty column width
	 */
	public $qty_width;

	/**
	 * @var int weight column width
	 */
	public $weight_width;

	/**
	 * @var int discount column width
	 */
	public $discount_width;

	/**
	 * @var int footertextcolor
	 */
	public $footertextcolor;

	/**
	 * Issuer
	 * @var Societe
	 */
	public $emetteur;

	/**
	 * @var bool Situation invoice type
	 */
	public $situationinvoice;

	/**
	 * @var float X position for the situation progress column
	 */
	public $posxprogress;

	/**
	 * @var bool Barcode error message
	 */
	private $messageErrBarcodeSet;


	/**
	 *	Constructor
	 *
	 *  @param		DoliDB		$db      Database handler
	 */
	public function __construct($db)
	{
		global $conf, $langs, $mysoc;

		// Translations
		$langs->loadLangs(array("main", "perso", "bills", "ultimatepdf@ultimatepdf"));

		$this->db = $db;
		$this->name = "ultimate_invoice";
		$this->description = $langs->trans('PDFUltimate_invoice1Description');
		$this->update_main_doc_field = 1; // Save the name of generated file as the main doc when generating a doc with this template
		$_SESSION['ultimatepdf_model'] = true;

		// Dimension page pour format A4
		$this->type = 'pdf';
		$formatarray = pdf_getFormat();
		$this->page_largeur = $formatarray['width'];
		$this->page_hauteur = $formatarray['height'];
		$this->format = array($this->page_largeur, $this->page_hauteur);
		$this->marge_gauche = isset($conf->global->ULTIMATE_PDF_MARGIN_LEFT) ? $conf->global->ULTIMATE_PDF_MARGIN_LEFT : 10;
		$this->marge_droite = isset($conf->global->ULTIMATE_PDF_MARGIN_RIGHT) ? $conf->global->ULTIMATE_PDF_MARGIN_RIGHT : 10;
		$this->marge_haute = isset($conf->global->ULTIMATE_PDF_MARGIN_TOP) ? $conf->global->ULTIMATE_PDF_MARGIN_TOP : 10;
		$this->marge_basse = isset($conf->global->ULTIMATE_PDF_MARGIN_BOTTOM) ? $conf->global->ULTIMATE_PDF_MARGIN_BOTTOM : 10;

		$this->option_logo = 1;                    // Display logo
		$this->option_tva = 1;                     // Manage the vat option FACTURE_TVAOPTION
		$this->option_modereg = 1;                 // Display payment mode
		$this->option_condreg = 1;                 // Display payment terms
		$this->option_codeproduitservice = 1;      // Display product-service code
		$this->option_multilang = 1;               // Available in several languages
		$this->option_escompte = 1;                // Displays if there has been a discount
		$this->option_credit_note = 1;             // Support credit notes
		$this->option_freetext = 1;				   // Support add of a personalised text
		$this->option_draft_watermark = 1;		   // Support add of a watermark on drafts

		$this->franchise = !$mysoc->tva_assuj;

		$dashdotted = isset($conf->global->ULTIMATE_DASH_DOTTED) ? $conf->global->ULTIMATE_DASH_DOTTED : '';
		if (!empty($conf->global->ULTIMATE_BORDERCOLOR_COLOR)) {
			$bordercolor = html2rgb($conf->global->ULTIMATE_BORDERCOLOR_COLOR);
			$this->border_style = array('width' => 0.2, 'cap' => 'butt', 'join' => 'miter', 'dash' => $dashdotted, 'color' => $bordercolor);
		}

		// Get source company
		$this->emetteur = $mysoc;
		if (empty($this->emetteur->country_code)) $this->emetteur->country_code = substr($langs->defaultlang, -2); // By default, if was not defined

		$this->tabTitleHeight = 8; // default height

		$this->tva = array();
		$this->localtax1 = array();
		$this->localtax2 = array();
		$this->atleastoneratenotnull = 0;
		$this->atleastonediscount = 0;
		$this->atleastoneref = 0;
		$this->atleastoneweight = 0;
		$this->situationinvoice = false;
		$this->atleastonephoto = false;
	}

	/**
	 *  Function to build pdf onto disk
	 *
	 *  @param		Object	$object				Id of object to generate
	 *  @param		Translate	$outputlangs	Lang output object
	 *  @param		string	$srctemplatepath	Full path of source filename for generator using a template file
	 *  @param		int		$hidedetails		Do not show line details
	 *  @param		int		$hidedesc			Do not show desc
	 *  @param		int		$hideref			Do not show ref
	 *  @param		object	$hookmanager		Hookmanager object
	 *  @return     int             			1=OK, 0=KO
	 */
	public function write_file($object, $outputlangs, $srctemplatepath = '', $hidedetails = 0, $hidedesc = 0, $hideref = 0)
	{
		global $user, $langs, $conf, $mysoc, $db, $hookmanager, $nblines;

		if (!empty($conf->global->ULTIMATE_TEXTCOLOR_COLOR)) {
			$textcolor =  html2rgb($conf->global->ULTIMATE_TEXTCOLOR_COLOR);
		}
		if (!empty($conf->global->ULTIMATE_SET_RADIUS)) {
			$roundradius = $conf->global->ULTIMATE_SET_RADIUS;
		}
		if (!empty($conf->global->ULTIMATE_BORDERCOLOR_COLOR)) {
			$bordercolor = html2rgb($conf->global->ULTIMATE_BORDERCOLOR_COLOR);
		}
		$dashdotted = $conf->global->ULTIMATE_DASH_DOTTED ?? 0;
		$this->border_style = array('width' => 0.2, 'cap' => 'butt', 'join' => 'miter', 'dash' => $dashdotted, 'color' => $bordercolor);

		dol_syslog("write_file outputlangs->defaultlang=" . (is_object($outputlangs) ? $outputlangs->defaultlang : 'null'));

		if (!is_object($outputlangs)) $outputlangs = $langs;

		// Load translation files required by the page
		$outputlangs->loadLangs(array("main", "dict", "companies", "bills", "products", "ultimatepdf@ultimatepdf"));

		if (!empty($conf->global->PDF_USE_ALSO_LANGUAGE_CODE) && $outputlangs->defaultlang != $conf->global->PDF_USE_ALSO_LANGUAGE_CODE) {
	    	global $outputlangsbis;
	    	$outputlangsbis = new Translate('', $conf);
	    	$outputlangsbis->setDefaultLang($conf->global->PDF_USE_ALSO_LANGUAGE_CODE);
	    	$outputlangsbis->loadLangs(array("main", "bills", "products", "dict", "companies"));
	    }

		$nblines = count($object->lines);

		$hidetop = 0;
		if (!empty($conf->global->MAIN_PDF_DISABLE_COL_HEAD_TITLE)) {
			$hidetop = $conf->global->MAIN_PDF_DISABLE_COL_HEAD_TITLE;
		}

		$realpatharray = $this->invoicePhotos($object->lines);
		$this->atleastonephoto = !empty($realpatharray);

		if ($conf->facture->dir_output) {
			$object->fetch_thirdparty();

			$deja_regle = $object->getSommePaiement(($conf->multicurrency->enabled && $object->multicurrency_tx != 1) ? 1 : 0);
			$amount_credit_notes_included = $object->getSumCreditNotesUsed(($conf->multicurrency->enabled && $object->multicurrency_tx != 1) ? 1 : 0);
			$amount_deposits_included = $object->getSumDepositsUsed(($conf->multicurrency->enabled && $object->multicurrency_tx != 1) ? 1 : 0);

			// Definition of $dir and $file
			if ($object->specimen) {
				$dir = $conf->facture->dir_output;
				$file = $dir . "/SPECIMEN.pdf";
			} else {
				$objectref = dol_sanitizeFileName($object->ref);
				$dir = $conf->facture->dir_output . "/" . $objectref;
				$file = $dir . "/" . $objectref . ".pdf";
			}
			if (!file_exists($dir)) {
				if (dol_mkdir($dir) < 0) {
					$this->error = $langs->trans("ErrorCanNotCreateDir", $dir);
					return 0;
				}
			}

			if (file_exists($dir)) {
				// Add pdfgeneration hook
				if (!is_object($hookmanager)) {
					include_once DOL_DOCUMENT_ROOT . '/core/class/hookmanager.class.php';
					$hookmanager = new HookManager($this->db);
				}
				$hookmanager->initHooks(array('pdfgeneration'));
				$parameters = array('file' => $file, 'object' => $object, 'outputlangs' => $outputlangs);
				global $action;
				$reshook = $hookmanager->executeHooks('beforePDFCreation', $parameters, $object, $action);    // Note that $action and $object may have been modified by some hooks

				// Set nblines with the new facture lines content after hook
				$nblines = count($object->lines);
				$nbpayments = count($object->getListOfPayments());

				// Create pdf instance
				$pdf = pdf_getInstance($this->format);
				$default_font_size = pdf_getPDFFontSize($outputlangs); // Must be after pdf_getInstance
				$pdf->SetAutoPageBreak(1, 0);
				
				$heightforinfotot = 40 + (4 * $nbpayments);	// Height reserved to output the info and total part
				$heightforfreetext = (isset($conf->global->MAIN_PDF_FREETEXT_HEIGHT) ? $conf->global->MAIN_PDF_FREETEXT_HEIGHT : 12);	// Height reserved to output the free text on last page

				$heightforfooter = (int)$this->marge_basse + (empty($conf->global->MAIN_GENERATE_DOCUMENTS_SHOW_FOOT_DETAILS) ? 12 : 22);	// Height reserved to output the footer (value include bottom margin)

				if (class_exists('TCPDF')) {
					$pdf->setPrintHeader(false);
					$pdf->setPrintFooter(false);
				}
				$pdf->SetFont(pdf_getPDFFont($outputlangs));

				// Set path to the background PDF File
				if (!empty($conf->global->ULTIMATEPDF_ADD_PDF_BACKGROUND) && !empty($conf->global->ULTIMATE_DESIGN)) {
					$id = $conf->global->ULTIMATE_DESIGN;
					if (file_exists($conf->ultimatepdf->dir_output . '/backgroundpdf/' . $id . '/' . $conf->global->ULTIMATEPDF_ADD_PDF_BACKGROUND)) {
						$pagecount = $pdf->setSourceFile($conf->ultimatepdf->dir_output . '/backgroundpdf/' . $id . '/' . $conf->global->ULTIMATEPDF_ADD_PDF_BACKGROUND);
						$tplidx = $pdf->importPage(1);
					}
				}

				$pdf->Open();
				$pagenb = 0;
				$pdf->SetDrawColor(128, 128, 128);

				$pdf->SetTitle($outputlangs->convToOutputCharset($object->ref));
				$pdf->SetSubject($outputlangs->transnoentities("PdfInvoiceTitle"));
				$pdf->SetCreator("Dolibarr " . DOL_VERSION);
				$pdf->SetAuthor($outputlangs->convToOutputCharset($user->getFullName($outputlangs)));
				$pdf->SetKeyWords($outputlangs->convToOutputCharset($object->ref) . " " . $outputlangs->transnoentities("PdfInvoiceTitle") . " " . $outputlangs->convToOutputCharset($object->thirdparty->name));
				if (!empty($conf->global->MAIN_DISABLE_PDF_COMPRESSION)) {
					$pdf->SetCompression(false);
				}

				 // Set certificate
				 $cert = empty($user->conf->CERTIFICATE_CRT) ? '' : $user->conf->CERTIFICATE_CRT;
				 // If use has no certificate, we try to take the company one
				 if (!$cert) {
					 $cert = empty($conf->global->CERTIFICATE_CRT) ? '' : $conf->global->CERTIFICATE_CRT;
				 }
				 // If a certificate is found
				 if ($cert) {
					 $info = array(
						 'Name' => $this->emetteur->name,
						 'Location' => getCountry($this->emetteur->country_code, 0),
						 'Reason' => 'INVOICE',
						 'ContactInfo' => $this->emetteur->email
					 );
					 $pdf->setSignature($cert, $cert, $this->emetteur->name, '', 2, $info);
				 }

				$pdf->SetMargins($this->marge_gauche, $this->marge_haute, $this->marge_droite);   // Left, Top, Right

				// Positionne $this->atleastoneref si on a au moins une ref 
				for ($i = 0; $i < $nblines; $i++) {
					if ($object->lines[$i]->product_ref) {
						$this->atleastoneref++;
					}
				}

				// Does we have at least one line with discount $this->atleastonediscount
				foreach ($object->lines as $line) {
					if ($line->remise_percent) {
						$this->atleastonediscount = true;
						break;
					}
				}

				// Situation invoice handling
				$this->situationinvoice = $object->situation_cycle_ref > 0 && $object->type == Facture::TYPE_SITUATION;
				
				// New page
				$pdf->AddPage();
				if (!empty($tplidx)) {
					$pdf->useTemplate($tplidx);
				}
				$pagenb++;

				$this->_pagehead($pdf, $object, 1, $outputlangs);

				$pdf->SetFont('', '', $default_font_size - 2);
				$pdf->MultiCell(0, 3, '');		// Set interline to 3
				$pdf->SetTextColorArray($textcolor);

				//catch logo height
				// Other Logo
				if (!empty($conf->global->ULTIMATE_DESIGN) && !empty($conf->global->ULTIMATE_OTHERLOGO_FILE)) {
					$id = $conf->global->ULTIMATE_DESIGN;
					$upload_dir	= $conf->ultimatepdf->dir_output . '/otherlogo/' . $id . '/';
					$filearray = dol_dir_list($upload_dir, "files", 0, '', '(\.meta|_preview.*\.png)$', 'name', 0, 1);
					$otherlogo = !empty($filearray[0]['name']) ? $upload_dir.$filearray[0]['name'] : '';
				}
				if (!empty($otherlogo) && is_readable($otherlogo)) {
					$logo_height = max(pdf_getUltimateHeightForOtherLogo($otherlogo, true), 20);
				} else {
					// MyCompany logo
					$logo = $conf->mycompany->dir_output . '/logos/' . $mysoc->logo;
					if (is_readable($logo)) {
						$logo_height = max(pdf_getUltimateHeightForLogo($logo, true), 20);
					}	
				}

				//Set $hautcadre
				if ((($conf->global->ULTIMATE_PDF_INVOICE_ADDALSOTARGETDETAILS ?? 0) == 1) || (!empty($conf->global->MAIN_INFO_SOCIETE_NOTE) && !empty($this->emetteur->note_private)) || (!empty($conf->global->MAIN_INFO_TVAINTRA) && !empty($this->emetteur->tva_intra))) {
					$hautcadre = 48;
				} else {
					$hautcadre = 40;
				}

				$tab_top = $this->marge_haute + $logo_height + $hautcadre + 14;

				$tab_top_newpage = (empty($conf->global->ULTIMATE_INVOICES_PDF_DONOTREPEAT_HEAD) ? $this->marge_haute + $logo_height + 10 : 18);

				$tab_width = $this->page_largeur - $this->marge_gauche - $this->marge_droite;
				if ($roundradius == 0) {
					$roundradius = 0.1; //RoundedRect don't support $roundradius to be 0
				}

				// Incoterm
				$height_incoterms = 0;
				$tab_top = $pdf->GetY();
				if ($conf->incoterm->enabled) {
					$desc_incoterms = $object->getIncotermsForPDF();
					if ($desc_incoterms) {
						$tab_top -= 2;
						$pdf->SetFont('', '', $default_font_size - 2);
						$pdf->writeHTMLCell($tab_width, 3, $this->marge_gauche + 1, $tab_top + 1, dol_htmlentitiesbr($desc_incoterms), 0, 1);

						$nexY = max($pdf->GetY(), $nexY);
	                    $height_incoterms = $nexY - $tab_top;

						// Rect prend une longueur en 3eme param
						$pdf->SetDrawColor(192, 192, 192);
						$pdf->RoundedRect($this->marge_gauche, $tab_top, $tab_width, $height_incoterms + 1, $roundradius, $round_corner = '1111', 'S', $this->border_style, $bgcolor);
						$tab_top = $nexY + 10;
					}
				}

				// Display notes
				$notetoshow = empty($object->note_public) ? '' : $object->note_public;
				if (!empty($conf->global->MAIN_ADD_SALE_REP_SIGNATURE_IN_INVOICE_NOTE)) {
					// Get first sale rep
					if (is_object($object->thirdparty)) {
						$salereparray = $object->thirdparty->getSalesRepresentatives($user);
						$salerepobj = new User($this->db);
						$salerepobj->fetch($salereparray[0]['id']);
						if (!empty($salerepobj->signature)) {
							$notetoshow = dol_concatdesc($notetoshow, $salerepobj->signature);
						}
					}
				}

				// Extrafields in note
				$extranote = $this->getExtrafieldsInHtml($object, $outputlangs);
				if (!empty($extranote)) {
					$notetoshow = dol_concatdesc($notetoshow, $extranote);
				}

				$tab_height = $this->page_hauteur - $tab_top_newpage - $heightforinfotot - $heightforfreetext - $heightforfooter;

				$pagenb = $pdf->getPage();
				if ($notetoshow && empty($conf->global->MAIN_PUBLIC_NOTE_IN_ADDRESS)) {
					$pageposbeforenote = $pagenb;
					if ($desc_incoterms) {
						$tab_top -= 6;
					} else {
						$tab_top = $pdf->GetY();
					}

					$substitutionarray = pdf_getSubstitutionArray($outputlangs, null, $object);
					complete_substitutions_array($substitutionarray, $outputlangs, $object);
					$notetoshow = make_substitutions($notetoshow, $substitutionarray, $outputlangs);
					$notetoshow = convertBackOfficeMediasLinksToPublicLinks($notetoshow);

					$pdf->startTransaction();

					$pdf->SetFont('', '', $default_font_size - 1);   // Dans boucle pour gerer multi-page
					// To avoid an issue when there is an image into signature
					$slug_tbr = substr($notetoshow, strpos($notetoshow, '<img'));
					$slug_length = strlen($slug_tbr);
					$notetoshow = substr($notetoshow, 0, -$slug_length);

					$pdf->writeHTMLCell($tab_width, 3, $this->marge_gauche + 1, $tab_top, dol_htmlentitiesbr($notetoshow), 0, 1);
					// Description
					$pageposafternote = $pdf->getPage();
					$posyafter = $pdf->GetY();

					if ($pageposafternote > $pageposbeforenote) {
						$pdf->rollbackTransaction(true);

						// prepair pages to receive notes
						while ($pagenb < $pageposafternote) {
							$pdf->AddPage();
							$pagenb++;
							if (!empty($tplidx)) $pdf->useTemplate($tplidx);
							if (empty($conf->global->ULTIMATE_INVOICES_PDF_DONOTREPEAT_HEAD)) $this->_pagehead($pdf, $object, 0, $outputlangs);
							// $this->_pagefoot($pdf,$object,$outputlangs,1);
							$pdf->setTopMargin($tab_top_newpage);
							// The only function to edit the bottom margin of current page to set it.
							$pdf->setPageOrientation('', 1, $heightforfooter + $heightforfreetext);
						}

						// back to start
						$pdf->setPage($pageposbeforenote);
						$pdf->setPageOrientation('', 1, $heightforfooter + $heightforfreetext);
						$pdf->SetFont('', '', $default_font_size - 1);
						$pdf->writeHTMLCell($tab_width, 3, $this->marge_gauche + 1, $tab_top, dol_htmlentitiesbr($notetoshow), 0, 1);
						$pageposafternote = $pdf->getPage();

						$posyafter = $pdf->GetY();

						if ($posyafter > ($this->page_hauteur - ($heightforfooter + $heightforfreetext + 20)))	// There is no space left for total+free text
						{
							$pdf->AddPage('', '', true);
							$pagenb++;
							$pageposafternote++;
							$pdf->setPage($pageposafternote);
							$pdf->setTopMargin($tab_top_newpage);
							// The only function to edit the bottom margin of current page to set it.
							$pdf->setPageOrientation('', 1, $heightforfooter + $heightforfreetext);
							$posyafter = $tab_top_newpage;
						}

						// apply note frame to previous pages
						$i = $pageposbeforenote;
						while ($i < $pageposafternote) {
							$pdf->setPage($i);

							$pdf->SetDrawColor(128, 128, 128);
							// Draw note frame
							if ($i > $pageposbeforenote) {
								$height_note = $this->page_hauteur - ($tab_top_newpage + $heightforfooter);
								$pdf->RoundedRect($this->marge_gauche, $tab_top_newpage - 1, $tab_width, $height_note + 1, $roundradius, '1111', 'S', array());
							} else {
								$height_note = $this->page_hauteur - ($tab_top + $heightforfooter);
								$pdf->RoundedRect($this->marge_gauche, $tab_top - 1, $tab_width, $height_note + 1, $roundradius, '1111', 'S', $this->border_style, $bgcolor);
							}

							// Add footer
							$pdf->setPageOrientation('', 1, 0);	// The only function to edit the bottom margin of current page to set it.
							$this->_pagefoot($pdf, $object, $outputlangs, 1);

							$i++;
						}

						// apply note frame to last page
						$pdf->setPage($pageposafternote);
						if (!empty($tplidx)) {
							$pdf->useTemplate($tplidx);
						}
						if (empty($conf->global->ULTIMATE_INVOICES_PDF_DONOTREPEAT_HEAD)) {
							$this->_pagehead($pdf, $object, 0, $outputlangs);
						}
						$height_note = $posyafter - $tab_top_newpage;
						$pdf->RoundedRect($this->marge_gauche, $tab_top_newpage - 1, $tab_width, $height_note + 1, $roundradius, '1111', 'S', $this->border_style, $bgcolor);
					} else {
						// No pagebreak
						$pdf->commitTransaction();
						//$posyafter = $pdf->GetY();
						$height_note = $posyafter - $tab_top;

						$pdf->RoundedRect($this->marge_gauche, $tab_top, $tab_width, $height_note + 1, $roundradius, '1111', 'S', $this->border_style, $bgcolor);

						if ($posyafter > ($this->page_hauteur - ($heightforfooter + $heightforfreetext + 20))) {
							// not enough space, need to add page
							$pdf->AddPage('', '', true);
							$pagenb++;
							$pageposafternote++;
							$pdf->setPage($pageposafternote);
							if (!empty($tplidx)) $pdf->useTemplate($tplidx);
							if (empty($conf->global->ULTIMATE_INVOICES_PDF_DONOTREPEAT_HEAD)) $this->_pagehead($pdf, $object, 0, $outputlangs);

							$posyafter = $tab_top_newpage;
						}
					}

					$tab_height = $tab_height - $height_note;
					$tab_top = $posyafter + 10;
				} else {
					$height_note = 0;
				}

				// Use new auto column system
				$this->prepareArrayColumnField($object, $outputlangs, $hidedetails, $hidedesc, $hideref);

				// Simulation de tableau pour connaitre la hauteur de la ligne de titre
				$pdf->startTransaction();
				$this->pdfTabTitles($pdf, $tab_top, $tab_height, $outputlangs, $hidetop);
				$pdf->rollbackTransaction(true);

				if (!$height_note && !$desc_incoterms) {
					$tab_top += 12;
				}

				$nexY = $tab_top + $this->tabTitleHeight + 2;
				$curY = $tab_top + $this->tabTitleHeight + 2;
				if (empty($conf->global->MAIN_PDF_DISABLE_COL_HEAD_TITLE)) {
					$nexY = $tab_top + $this->tabTitleHeight - 8;
				} else {
					$nexY = $tab_top + $this->tabTitleHeight - 2;
				}

				// Loop on each lines
				$pageposbeforeprintlines = $pdf->getPage();
				$pagenb = $pageposbeforeprintlines;
				$line_number = 1;
				$countryEnabled = !empty($conf->global->ULTIMATE_PRODUCT_ENABLE_CUSTOMCOUNTRYCODE);
				$showBarcode = ($conf->global->ULTIMATEPDF_GENERATE_INVOICES_WITH_PRODUCTS_BARCODE ?? 0) == 1;
				$extraSpacing = $showBarcode || $countryEnabled;
				$productDetails = array();
				for ($i = 0; $i < $nblines; $i++) {
					$curY = $nexY;
					$pdf->SetFont('', '', $default_font_size - 2);   // Into loop to work with multipage
					$pdf->SetTextColorArray($textcolor);
					
					$product = null;
					$line = $object->lines[$i];
					$showCountry = $countryEnabled && $line->product_type != 1 && $line->product_type != 9;
					if (($showCountry || $showBarcode) && $line->product_type != 9 && !empty($line->fk_product) && $this->getColumnStatus('desc')) {
						$id = $line->fk_product;
						if (!array_key_exists($id, $productDetails)) {
							$productDetails[$id] = $this->invoiceProductDetails($id, $showBarcode);
						}
						$product = $productDetails[$id];
					}

					// Define size of image if we need it
					$imglinesize = array();
					if (!empty($realpatharray[$i])) $imglinesize = pdf_getSizeForImage($realpatharray[$i]);

					$pdf->setTopMargin($tab_top_newpage);
					//If we aren't on last lines footer space needed is on $heightforfooter
					if ($i != $nblines - 1) {
						$bMargin = $heightforfooter;
					} else {
						//We are on last item, need to check all footer (freetext, ...)
						$bMargin = $heightforfooter + $heightforfreetext + $heightforinfotot;
					}
					$pdf->setPageOrientation('', 1, $bMargin);	// The only function to edit the bottom margin of current page to set it.
					$pageposbefore = $pdf->getPage();

					$showpricebeforepagebreak = 1;
					$posYAfterImage = 0;
					$posYStartDescription = 0;
					$posYAfterDescription = 0;
					$picture = false;
					$posYAfterCustom = 0;
					$posYAfterBarcode = 0;

					if ($this->getColumnStatus('picture')) {
						// We start with Photo of product line
						if (isset($imglinesize['width']) && isset($imglinesize['height']) && ($curY + $imglinesize['height']) > ($this->page_hauteur - $bMargin))	// If photo too high, we moved completely on new page
						{
							$pdf->AddPage('', '', true);
							if (!empty($tplidx)) $pdf->useTemplate($tplidx);
							$pdf->setPage($pageposbefore + 1);

							$curY = $tab_top_newpage;
							$showpricebeforepagebreak = 0;
						}

						if (!empty($this->cols['picture']) && isset($imglinesize['width']) && isset($imglinesize['height'])) {
							$curX = $this->getColumnContentXStart('picture') - 1;
							$pdf->Image($realpatharray[$i], $curX, $curY + 1, $imglinesize['width'], $imglinesize['height'], '', '', '', 2, 300);	// Use 300 dpi
							// $pdf->Image does not increase value return by getY, so we save it manually
							$posYAfterImage = $curY + $imglinesize['height'];
							$picture = true;
						}
					}

					if ($picture) {
						$nexY = $posYAfterImage;
					}

					if ($this->getColumnStatus('vat') == true) {
						$vatorprice = $this->getColumnContentXStart('vat');
					} elseif ($this->getColumnStatus('subprice') == true) {
						$vatorprice = $this->getColumnContentXStart('subprice');
					} elseif ($this->getColumnStatus('discount') == true) {
						$vatorprice = $this->getColumnContentXStart('discount');
					} elseif ($this->getColumnStatus('upafter') == true) {
						$vatorprice = $this->getColumnContentXStart('upafter');
					} else {
						$vatorprice = $this->getColumnContentXStart('qty');
					}
					// Description of product line
					if (!empty($conf->milestone->enabled) && $object->lines[$i]->product_type == 9) {
						$curX = $this->getColumnContentXStart('desc') + 1.5;
						$text_length = ($picture ? $this->getColumnContentXStart('picture') - 2 : $vatorprice - 2);
					} else {
						$curX = $this->getColumnContentXStart('desc');
						$text_length = ($picture ? $this->getColumnContentXStart('picture') : $vatorprice);
					}

					if ($this->getColumnStatus('desc')) {
						$pdf->startTransaction();
						if ($conf->global->ULTIMATE_DOCUMENTS_WITH_REF == "yes" && $this->atleastoneref == true) {
							$hideref = 1;
						} else {
							$hideref = (GETPOST('hideref', 'int') ? GETPOST('hideref', 'int') : (!empty($conf->global->MAIN_GENERATE_DOCUMENTS_HIDE_REF) ? 1 : 0));
						}
						$hidedetails = (GETPOST('hidedetails', 'int') ? GETPOST('hidedetails', 'int') : (!empty($conf->global->MAIN_GENERATE_DOCUMENTS_HIDE_DETAILS) ? 1 : 0));
						$hidedesc = (GETPOST('hidedesc', 'int') ? GETPOST('hidedesc', 'int') : (!empty($conf->global->MAIN_GENERATE_DOCUMENTS_HIDE_DESC) ?  1 : 0));

						$posYStartDescription = $curY;
						//$this->printColDescContent($pdf, $curY, 'desc', $object, $i, $outputlangs, $hideref, $hidedesc);
						pdf_writelinedesc($pdf, $object, $i, $outputlangs, $text_length - $curX, 3, $curX, $curY + 0.5, $hideref, $hidedesc);
						$posYAfterDescription = $pdf->GetY();
						list($posYAfterCustom, $posYAfterBarcode) = $this->drawProductExtras(
							$pdf, $product, $outputlangs, $curX, $text_length - $curX, $posYAfterDescription, $default_font_size, $showCountry, $showBarcode
						);
						$pageposafter = $pdf->getPage();

						if ($pageposafter > $pageposbefore)	// There is a pagebreak
						{
							$posYAfterImage = $tab_top_newpage + ($imglinesize['height'] ?? 0);
							$pdf->rollbackTransaction(true);
							$pageposafter = $pageposbefore;
							$posYStartDescription = $curY;
							$pdf->setPageOrientation('', 1, $heightforfooter);	// The only function to edit the bottom margin of current page to set it.
							//$this->printColDescContent($pdf, $curY, 'desc', $object, $i, $outputlangs, $hideref, $hidedesc);
							pdf_writelinedesc($pdf, $object, $i, $outputlangs, $text_length - $curX, 3, $curX + 1, $curY + 0.5, $hideref, $hidedesc);
							$posYAfterDescription = $pdf->GetY();
							list($posYAfterCustom, $posYAfterBarcode) = $this->drawProductExtras(
								$pdf, $product, $outputlangs, $curX, $text_length - $curX, $posYAfterDescription, $default_font_size, $showCountry, $showBarcode
							);
							$pageposafter = $pdf->getPage();

							if ($posYAfterDescription > ($this->page_hauteur - $bMargin))	// There is no space left for total+free text
							{
								if ($i == ($nblines - 1))	// No more lines, and no space left to show total, so we create a new page
								{
									$pdf->AddPage('', '', true);
									if (!empty($tplidx)) $pdf->useTemplate($tplidx);
									$pdf->setPage($pageposafter + 1);
								}
							} else {
								// We found a page break
								$showpricebeforepagebreak = 1;
							}
						} else	// No pagebreak
						{
							$pdf->commitTransaction();
						}
						$posYAfterDescription = $pdf->GetY();
					}
					$nexY = max($pdf->GetY(), $posYAfterImage, $posYAfterCustom, $posYAfterBarcode);

					$pageposafter = $pdf->getPage();

					$pdf->setPage($pageposbefore);
					$pdf->setTopMargin($this->marge_haute);
					$pdf->setPageOrientation('', 1, 0);	// The only function to edit the bottom margin of current page to set it.	

					// We suppose that a too long description or photo were moved completely on next page
					if ($pageposafter > $pageposbefore && empty($showpricebeforepagebreak)) {
						$pdf->setPage($pageposafter);
						$curY = $tab_top_newpage;
					}
					if ($nexY > $curY && $pageposafter > $pageposbefore) {
						$pdf->setPage($pageposafter);
						$curY = $tab_top_newpage + 1;
					}

					$pdf->SetFont('', '', $default_font_size - 2);   // On repositionne la police par defaut

					//Some nice example
					//datewanted extrafields on line
					/*$object->lines[$i]->fetch_optionals($object->lines[$i]->id);
					$datewanted=$object->lines[$i]->array_options['options_datewanted'];
					if ($this->getColumnStatus('datewanted') && array_key_exists($i,$object->lines))
					{
						$this->printStdColumnContent($pdf, $curY, 'datewanted', dol_print_date($datewanted,'day'));
						$nexY = max($pdf->GetY(),$nexY);
					}
					
					//Devis applicable
					if (!empty($object->lines[$i]->fk_product))
					{
						$product = new Product($db);						
						if (! empty($conf->product->enabled)) $upload_dir = $conf->product->multidir_output[$product->ismultientitymanaged].'/'.get_exdir(0, 0, 0, 0, $object->lines[$i], 'product').dol_sanitizeFileName($object->lines[$i]->ref);
						$regextoinclude='\.(pdf)$';
						$filearray = dol_dir_list($upload_dir, "files", 1, $regextoinclude, '', 'name', SORT_ASC, 1);					
						$devis=($filearray[0]['relativename']);
					}
					if ($this->getColumnStatus('devis') && array_key_exists($i,$object->lines))
					{
						$this->printStdColumnContent($pdf, $curY, 'devis', $devis);
						$nexY = max($pdf->GetY(),$nexY);
					}*/

					if ($posYStartDescription > $posYAfterDescription && $pageposafter > $pageposbefore) {
						$pdf->setPage($pageposbefore);
						$curY = $posYStartDescription;
					}
					if ($curY + 4 > ($this->page_hauteur - $heightforfooter)) {
						$pdf->setPage($pageposafter);
						$curY = $tab_top_newpage;
					}

					//Line numbering
					if (!empty($conf->global->ULTIMATE_INVOICES_WITH_LINE_NUMBER)) {
						// Numbering
						if ($this->getColumnStatus('num') && array_key_exists($i, $object->lines) && $object->lines[$i]->product_type != 9) {
							$this->printStdColumnContent($pdf, $curY, 'num', $line_number);
							//$nexY = max($pdf->GetY(),$nexY);
							$line_number++;
						}
					}

					//  Column reference
					if ($conf->global->ULTIMATE_DOCUMENTS_WITH_REF == "yes" && $this->atleastoneref == true) {
						if ($this->getColumnStatus('ref')) {
							$productRef = pdf_getlineref($object, $i, $outputlangs, $hidedetails);
							$this->printStdColumnContent($pdf, $curY, 'ref', $productRef);
							//$nexY = max($pdf->GetY(), $nexY);
						}
					}

					// VAT Rate
					if ($conf->global->ULTIMATE_GENERATE_DOCUMENTS_WITHOUT_VAT == "no" && empty($conf->global->ULTIMATE_SHOW_HIDE_VAT_COLUMN)) {
						// VAT Rate
						if ($this->getColumnStatus('vat')) {
							$vat_rate = pdf_getlinevatrate($object, $i, $outputlangs, $hidedetails);
							$this->printStdColumnContent($pdf, $curY, 'vat', $vat_rate);
							//$nexY = max($pdf->GetY(),$nexY);
						}
					}

					// Unit price before discount
					if (empty($conf->global->ULTIMATE_SHOW_HIDE_PUHT)) {
						if ($this->getColumnStatus('subprice')) {
							$up_excl_tax = pdf_getlineupexcltax($object, $i, $outputlangs, $hidedetails);
							$this->printStdColumnContent($pdf, $curY, 'subprice', $up_excl_tax);
							//$nexY = max($pdf->GetY(),$nexY);
						}
					}

					// Discount on line                	
					if ($this->getColumnStatus('discount') && $object->lines[$i]->remise_percent) {
						$remise_percent = pdf_getlineremisepercent($object, $i, $outputlangs, $hidedetails);
						$this->printStdColumnContent($pdf, $curY, 'discount', $remise_percent);
						//$nexY = max($pdf->GetY(),$nexY);
					}

					// Unit price after discount
					if ($this->atleastonediscount && !empty($conf->global->ULTIMATE_GENERATE_INVOICES_WITH_PUAFTER)) {
						if ($remise_percent == dol_print_reduction(100, $langs)) {
							$up_after = price(0);
							$this->printStdColumnContent($pdf, $curY, 'upafter', $up_after);
							//$nexY = max($pdf->GetY(),$nexY);
						} else {
							if ($this->getColumnStatus('upafter') && $object->lines[$i]->remise_percent > 0) {
								$up_after = price(price2num($up_excl_tax, 'MU') * price2num(1 - price2num($remise_percent, 'MU') / 100, 'MU'));
								$this->printStdColumnContent($pdf, $curY, 'upafter', $up_after);
								//$nexY = max($pdf->GetY(),$nexY);
							}
						}
					}

					// Quantity
					$hidedetails = (!empty($conf->global->ULTIMATE_SHOW_HIDE_QTY) ? 1 : 0);
					$qty = pdf_getlineqty($object, $i, $outputlangs, $hidedetails);
					if ($this->getColumnStatus('qty')) {
						$this->printStdColumnContent($pdf, $curY, 'qty', $qty);
					}

					// Weight
					$hidedetails = (empty($conf->global->ULTIMATE_GENERATE_INVOICES_WITH_WEIGHT_COLUMN) ? 1 : 0);
					$weight = pdf_getlineweight($object, $i, $outputlangs, $hidedetails);
					if ($this->getColumnStatus('weight')) {
						$this->printStdColumnContent($pdf, $curY, 'weight', $weight);
					}

					// Situation progress
					$hidedetails = 0;
					if (!empty($conf->global->INVOICE_USE_SITUATION) && $object->type == Facture::TYPE_SITUATION) {
						$progress = pdf_getlineprogress($object, $i, $outputlangs, $hidedetails);
						$this->printStdColumnContent($pdf, $curY, 'progress', $progress);
					}

					// Unit
					if ($this->getColumnStatus('unit') && $object->lines[$i]->product_type != 9) {
						$unit = $object->lines[$i]->getLabelOfUnit('short');
						$this->printStdColumnContent($pdf, $curY, 'unit', $unit);
					}

					if (!empty($conf->global->ULTIMATE_SHOW_LINE_TTTC)) {
						// Total TTC line
						$hidedetails = (!empty($conf->global->ULTIMATE_SHOW_HIDE_THT) ? 1 : 0);
						$total_incl_tax = pdf_getlinetotalwithtax($object, $i, $outputlangs, $hidedetails);

						if ($this->getColumnStatus('totalincltax')) {
							if (!empty($conf->milestone->enabled) && $object->lines[$i]->product_type == 9) $curY += 1;
							$this->printStdColumnContent($pdf, $curY, 'totalincltax', $total_incl_tax);
						}
					} else {
						// Total HT line
						$hidedetails = (!empty($conf->global->ULTIMATE_SHOW_HIDE_THT) ? 1 : 0);
						$total_excl_tax = pdf_getlinetotalexcltax($object, $i, $outputlangs, $hidedetails);

						if ($this->getColumnStatus('totalexcltax')) {
							if (!empty($conf->milestone->enabled) && $object->lines[$i]->product_type == 9) $curY += 1;
							$this->printStdColumnContent($pdf, $curY, 'totalexcltax', $total_excl_tax);
						}
					}

					$parameters = array(
						'object' => $object,
						'i' => $i,
						'pdf' => &$pdf,
						'curY' => &$curY,
						'nexY' => &$nexY,
						'outputlangs' => $outputlangs,
						'hidedetails' => $hidedetails
					);
					$reshook = $hookmanager->executeHooks('printPDFline', $parameters, $this);    // Note that $object may have been modified by hook

					$sign = 1;
					if (isset($object->type) && $object->type == 2 && !empty($conf->global->INVOICE_POSITIVE_CREDIT_NOTE)) $sign = -1;
					// Collecte des totaux par valeur de tva dans $this->tva["taux"]=total_tva
					$prev_progress = $object->lines[$i]->get_prev_progress($object->id);
					if ($prev_progress > 0 && !empty($object->lines[$i]->situation_percent)) // Compute progress from previous situation
					{
						if ($conf->multicurrency->enabled && $object->multicurrency_tx != 1) $tvaligne = $sign * $object->lines[$i]->multicurrency_total_tva * ($object->lines[$i]->situation_percent - $prev_progress) / $object->lines[$i]->situation_percent;
						else $tvaligne = $sign * $object->lines[$i]->total_tva * ($object->lines[$i]->situation_percent - $prev_progress) / $object->lines[$i]->situation_percent;
					} else {
						if ($conf->multicurrency->enabled && $object->multicurrency_tx != 1) $tvaligne = $sign * $object->lines[$i]->multicurrency_total_tva;
						else $tvaligne = $sign * $object->lines[$i]->total_tva;
					}

					$localtax1ligne = $object->lines[$i]->total_localtax1;
					$localtax2ligne = $object->lines[$i]->total_localtax2;
					$localtax1_rate = $object->lines[$i]->localtax1_tx;
					$localtax2_rate = $object->lines[$i]->localtax2_tx;
					$localtax1_type = $object->lines[$i]->localtax1_type;
					$localtax2_type = $object->lines[$i]->localtax2_type;

					if ($object->remise_percent) $tvaligne -= ($tvaligne * $object->remise_percent) / 100;
					if ($object->remise_percent) $localtax1ligne -= ($localtax1ligne * $object->remise_percent) / 100;
					if ($object->remise_percent) $localtax2ligne -= ($localtax2ligne * $object->remise_percent) / 100;

					$vatrate = (string) $object->lines[$i]->tva_tx;

					// Retrieve type from database for backward compatibility with old records
					if ((!isset($localtax1_type) || $localtax1_type == '' || !isset($localtax2_type) || $localtax2_type == '') // if tax type not defined
						&& (!empty($localtax1_rate) || !empty($localtax2_rate))
					) // and there is local tax
					{
						$localtaxtmp_array = getLocalTaxesFromRate($vatrate, 0, $object->thirdparty, $mysoc);
						$localtax1_type = $localtaxtmp_array[0];
						$localtax2_type = $localtaxtmp_array[2];
					}

					// retrieve global local tax
					if ($localtax1_type && $localtax1ligne != 0)
						$this->localtax1[$localtax1_type][$localtax1_rate] += $localtax1ligne;
					if ($localtax2_type && $localtax2ligne != 0)
						$this->localtax2[$localtax2_type][$localtax2_rate] += $localtax2ligne;

					if (($object->lines[$i]->info_bits & 0x01) == 0x01) $vatrate .= '*';
					if (!isset($this->tva[$vatrate])) 				$this->tva[$vatrate] = 0;
					$this->tva[$vatrate] += $tvaligne;

					if ($posYAfterImage > $posYAfterDescription) $nexY = $posYAfterImage;

					// Add line
					if (!empty($conf->global->ULTIMATE_INVOICE_PDF_DASH_BETWEEN_LINES) && $i < ($nblines - 1) && $object->lines[$i]->product_type != 9 && $object->lines[$i + 1]->product_type != 9 && !($object->lines[$i + 1]->pagebreak == true)) {
						$pdf->setPage($pageposafter);
						$pdf->SetLineStyle(array('dash' => '1, 1', 'color' => array(70, 70, 70)));
						if ($extraSpacing) {
							$pdf->line($this->marge_gauche, $nexY + 4, $this->page_largeur - $this->marge_droite, $nexY + 4);
						} else {
						$pdf->line($this->marge_gauche, $nexY + 1, $this->page_largeur - $this->marge_droite, $nexY + 1);
						}
						$pdf->SetLineStyle(array('dash' => 0));
					}

					if ($extraSpacing) {
						$nexY += 4;    // Passe espace entre les lignes
					} else {
						$nexY += 2;
					} 
					
					// Detect if some page were added automatically and output _tableau for past pages
					while ($pagenb < $pageposafter) {
						$pdf->setPage($pagenb);
						if ($pagenb == $pageposbeforeprintlines) {
							$this->_tableau($pdf, $tab_top, $this->page_hauteur - $tab_top - $heightforfooter, 0, $outputlangs, $hidetop, 1, $object->multicurrency_code);
						} else {
							$this->_tableau($pdf, $tab_top_newpage, $this->page_hauteur - $tab_top_newpage - $heightforfooter, 0, $outputlangs, 0, 1, $object->multicurrency_code);
						}
						$this->_pagefoot($pdf, $object, $outputlangs, 1);
						$pagenb++;
						$pdf->setPage($pagenb);
						$pdf->setPageOrientation('', 1, 0);	// The only function to edit the bottom margin of current page to set it.
						if (empty($conf->global->ULTIMATE_INVOICES_PDF_DONOTREPEAT_HEAD)) $this->_pagehead($pdf, $object, 0, $outputlangs);
					}

					if (isset($object->lines[$i + 1]->pagebreak) && $object->lines[$i + 1]->pagebreak) {
						if ($pagenb == $pageposafter && $pagenb != 1) {
							$this->_tableau($pdf, $tab_top_newpage, $this->page_hauteur - $tab_top_newpage - $heightforfooter, 0, $outputlangs, $hidetop, 1, $object->multicurrency_code);
						} else {
							$this->_tableau($pdf, $tab_top, $this->page_hauteur - $tab_top - $heightforfooter, 0, $outputlangs, 0, 1, $object->multicurrency_code);
						}

						$this->_pagefoot($pdf, $object, $outputlangs, 1);
						// New page
						$pdf->AddPage();
						if (!empty($tplidx)) $pdf->useTemplate($tplidx);
						$pagenb++;
						if (empty($conf->global->ULTIMATE_INVOICES_PDF_DONOTREPEAT_HEAD)) $this->_pagehead($pdf, $object, 0, $outputlangs);
					}
				}

				// Show square
				if ($pagenb == $pageposbeforeprintlines) {
					$this->_tableau($pdf, $tab_top, $this->page_hauteur - $tab_top - $heightforinfotot - $heightforfreetext - $heightforfooter, 0, $outputlangs, 0, 0, $object->multicurrency_code);
					$bottomlasttab = $this->page_hauteur - $heightforinfotot - $heightforfreetext - $heightforfooter + 1;
				} else {
					$this->_tableau($pdf, $tab_top_newpage, $this->page_hauteur - $tab_top_newpage - $heightforinfotot - $heightforfreetext - $heightforfooter, 0, $outputlangs, 0, 0, $object->multicurrency_code);
					$bottomlasttab = $this->page_hauteur - $heightforinfotot - $heightforfreetext - $heightforfooter + 1;
				}

				// Affiche zone infos
				$posy = $this->_tableau_info($pdf, $object, $bottomlasttab, $outputlangs);

				// Affiche zone totaux
				$posy = $this->_tableau_tot($pdf, $object, $deja_regle, $bottomlasttab, $outputlangs);

				// Affiche zone versements
				if (($deja_regle || $amount_credit_notes_included || $amount_deposits_included) && empty($conf->global->INVOICE_NO_PAYMENT_DETAILS)) {
					$posy = $this->_tableau_versements($pdf, $object, $posy, $outputlangs);
				}

				// Affiche zone numbertowords
				$posy = $this->_tableau_numbertowords($pdf, $object, $posy, $outputlangs);

				// Affiche zone signature responsable
				$posy = $this->_signature($pdf, $object, $posy, $outputlangs);

				// Pied de page
				if ($object->mode_reglement_code == 'LCR') {
					$this->_pagefoot($pdf, $object, $outputlangs);

					// New page
					$pdf->AddPage();
					$this->_pagehead($pdf, $object, 0, $outputlangs);
					pdf_ultimatepagefoot($pdf, $outputlangs, 'FACTURE_FREE_TEXT', $this->emetteur, ($this->marge_haute) + 80, $this->marge_gauche, $this->page_hauteur, $object, $showdetails, $hidefreetext, $footertextcolor);
					$this->_pagelcr($pdf, $object, 180, $outputlangs);
				} else {
					$this->_pagefoot($pdf, $object, $outputlangs);
					if (method_exists($pdf, 'AliasNbPages')) $pdf->AliasNbPages();
				}

				if ($this->situationinvoice && $object->mode_reglement_code !== 'LCR')
				{
					$pdf->AddPage();
					if (! empty($tplidx)) $pdf->useTemplate($tplidx);
					$pagenb++;
					if (empty($conf->global->ULTIMATE_INVOICES_PDF_DONOTREPEAT_HEAD)) $this->_pagehead($pdf, $object, 0, $outputlangs);
					$this->_pagefoot($pdf, $object, $outputlangs);
					if (method_exists($pdf,'AliasNbPages')) $pdf->AliasNbPages();

					$curY = $tab_top_newpage;
					$curX = $this->marge_gauche;

					$pdf->SetFont('', '', $default_font_size - 1);   // Into loop to work with multipage
					$pdf->SetTextColorArray($textcolor);

					$pdf->setTopMargin($tab_top_newpage);
					$pdf->setPageOrientation('', 1, $heightforfooter);	// The only function to edit the bottom 

					$previousinvoices = count($object->tab_previous_situation_invoice) ? $object->tab_previous_situation_invoice : array();

					$remain_to_pay = 0;

					// Add symbol of currency 
					$cursymbolbefore = $cursymbolafter = '';
					if ($conf->currency) {
						$currencyCode = (!empty($object->multicurrency_code) ? $object->multicurrency_code : $conf->currency);
						$currency_symbol = $langs->getCurrencySymbol($currencyCode);
						$listofcurrenciesbefore = array('$', 'CAD', '£', 'S/.', '¥');
						if (in_array($currency_symbol, $listofcurrenciesbefore)) $cursymbolbefore .= $currency_symbol;
						else {
							$tmpcur = $currency_symbol;
							$cursymbolafter .= ($tmpcur == $currency_symbol ? ' ' . $tmpcur : $tmpcur);
						}
					}				
					
					$posy = $curY;
					$posx = $curX;

					$width = 70;
					$width2 = $this->page_largeur - $posx - $width - $this->marge_droite;
					$useborder=0;
					$index = 0;

					$height = 4;

			        $sign=1;
			        if ($object->type == 2 && ! empty($conf->global->INVOICE_POSITIVE_CREDIT_NOTE)) $sign=-1;

					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', 'B', $default_font_size + 3);

					$pdf->SetXY($posx, $posy);

					$depositsamount=$object->getSumDepositsUsed();
					$deja_regle = $object->getSommePaiement();

					$tot_deja_regle = ($depositsamount + $deja_regle);

					$previousinvoices[] = $object;
					
					//$force_to_zero = false;

					$j = 0;
					while ($j < count($previousinvoices))
					{
						$situationinvoice = $previousinvoices[$j];
						
						$posy += 7;
						$index = 0;

						$pdf->SetTextColorArray($textcolor);
						$pdf->SetFont('','B', $default_font_size + 3);

						$pageposbefore=$pdf->getPage();
						$pdf->startTransaction();

						$pdf->SetXY($posx,$posy);

						$ref = $outputlangs->transnoentities("InvoiceSituation").$outputlangs->convToOutputCharset(" n°".$situationinvoice->situation_counter);

						$pdf->MultiCell($this->page_largeur-($this->marge_droite+$this->marge_gauche), 3, $ref. ' '.$situationinvoice->ref, 0, 'L', 0);

						$pdf->SetFont('','', $default_font_size - 1);

						$sign = 1;
						if ($situationinvoice->type == 2 && !empty($conf->global->INVOICE_POSITIVE_CREDIT_NOTE)) $sign = -1;

						$posy += 8;
						// Total HT
						$pdf->SetFillColor(224, 224, 224);
						$pdf->SetXY($posx, $posy);
						$pdf->MultiCell($width, $height, $outputlangs->transnoentities("TotalHT"), 0, 'L', 1);

						$total_ht = ($conf->multicurrency->enabled && $situationinvoice->multicurrency_tx != 1 ? $situationinvoice->multicurrency_total_ht : $situationinvoice->total_ht);
						$pdf->SetXY($posx + $width, $posy);
						$pdf->MultiCell($width2, $height, $cursymbolbefore . price($sign * ($total_ht + (!empty($situationinvoice->remise) ? $situationinvoice->remise : 0)), 0, $outputlangs) . $cursymbolafter, 0, 'R', 1);

						$tvas = array();
						for ($i = 0; $i < count($situationinvoice->lines); $i++) {
							$prev_progress = $situationinvoice->lines[$i]->get_prev_progress($situationinvoice->id);
							if ($prev_progress > 0 && !empty($situationinvoice->lines[$i]->situation_percent)) // Compute progress from previous situation
							{
								if ($conf->multicurrency->enabled && $situationinvoice->multicurrency_tx != 1) $tvaligne = $sign * $situationinvoice->lines[$i]->multicurrency_total_tva * ($situationinvoice->lines[$i]->situation_percent - $prev_progress) / $situationinvoice->lines[$i]->situation_percent;
								else $tvaligne = $sign * $situationinvoice->lines[$i]->total_tva * ($situationinvoice->lines[$i]->situation_percent - $prev_progress) / $situationinvoice->lines[$i]->situation_percent;
							} else {
								if ($conf->multicurrency->enabled && $situationinvoice->multicurrency_tx != 1) $tvaligne = $sign * $situationinvoice->lines[$i]->multicurrency_total_tva;
								else $tvaligne = $sign * $situationinvoice->lines[$i]->total_tva;
							}

							if ($situationinvoice->remise_percent) $tvaligne -= ($tvaligne * $situationinvoice->remise_percent) / 100;

							$tvaligne = price2num($cursymbolbefore . price($tvaligne) . $cursymbolafter, 'MT');

							$vatrate = (string) $situationinvoice->lines[$i]->tva_tx;

							if (($situationinvoice->lines[$i]->info_bits & 0x01) == 0x01) $vatrate .= '*';
							if (!isset($tvas[$vatrate])) 				$tvas[$vatrate] = 0;
							$tvas[$vatrate] += $tvaligne;
						}

						// Show VAT by rates and total
						$pdf->SetFillColor(248, 248, 248);
						foreach ($tvas as $tvakey => $tvaval) {
							if ($tvakey != 0)    // On affiche pas taux 0
							{
								$index++;
								$pdf->SetXY($posx, $posy + $height * $index);

								$tvacompl = '';
								if (preg_match('/\*/', $tvakey)) {
									$tvakey = str_replace('*', '', $tvakey);
									$tvacompl = " (" . $outputlangs->transnoentities("NonPercuRecuperable") . ")";
								}
								$totalvat = $outputlangs->transcountrynoentities("TotalVAT", $mysoc->country_code) . ' ';
								$totalvat .= vatrate($tvakey, 1) . $tvacompl;
								$pdf->MultiCell($width, $height, $totalvat, 0, 'L', 1);

								$pdf->SetXY($posx + $width, $posy + $height * $index);
								$pdf->MultiCell($width2, $height, $cursymbolbefore . price($tvaval, 0, $outputlangs) . $cursymbolafter, 0, 'R', 1);
							}
						}

						$index++;

						$total_ttc = ($conf->multicurrency->enabled && $situationinvoice->multicurrency_tx != 1) ? $situationinvoice->multicurrency_total_ttc : $situationinvoice->total_ttc;

						// Total TTC
						$pdf->SetXY($posx, $posy + $height * $index);
						$pdf->SetTextColorArray($textcolor);
						$pdf->SetFillColor(224, 224, 224);
						$pdf->MultiCell($width, $height, $outputlangs->transnoentities("TotalTTC"), $useborder, 'L', 1);

						$pdf->SetXY($posx + $width, $posy + $height * $index);
						$pdf->MultiCell($width2, $height, $cursymbolbefore . price($sign * $total_ttc, 0, $outputlangs) . $cursymbolafter, $useborder, 'R', 1);

						$index++;

						$pdf->SetTextColorArray($textcolor);

						$creditnoteamount = ($conf->multicurrency->enabled && $situationinvoice->multicurrency_tx != 1) ? $situationinvoice->getSumCreditNotesUsed(1) : $situationinvoice->getSumCreditNotesUsed();
						$depositsamount = ($conf->multicurrency->enabled && $situationinvoice->multicurrency_tx != 1) ? $situationinvoice->getSumDepositsUsed(1) : $situationinvoice->getSumDepositsUsed();
						$deja_regle = ($conf->multicurrency->enabled && $situationinvoice->multicurrency_tx != 1) ? $situationinvoice->getSommePaiement(1) : $situationinvoice->getSommePaiement();
						
						$resteapayer = price2num($total_ttc - $deja_regle - $creditnoteamount - $depositsamount, 'MT');
						if ($situationinvoice->paye) $resteapayer = 0;

						$y = 0;

						// Already paid + Deposits
						$tot_deja_regle = $deja_regle + $depositsamount;

						$pdf->SetXY($posx, $posy + $height * $index);
						$pdf->MultiCell($width, $height, $outputlangs->transnoentities("Paid"), 0, 'L', 0);
						$pdf->SetXY($posx + $width, $posy + $height * $index);
						$pdf->MultiCell($width2, $height, $cursymbolbefore . price($tot_deja_regle, 0, $outputlangs) . $cursymbolafter, 0, 'R', 0);

						// Credit note
						if ($creditnoteamount) {
							$index++;
							$pdf->SetXY($posx, $posy + $height * $index);
							$pdf->MultiCell($width, $height, $outputlangs->transnoentities("CreditNotes"), 0, 'L', 0);
							$pdf->SetXY($posx + $width, $posy + $height * $index);
							$pdf->MultiCell($width2, $height, $cursymbolbefore . price($creditnoteamount, 0, $outputlangs) . $cursymbolafter, 0, 'R', 0);
						}

						// Escompte
						if ($situationinvoice->close_code == Facture::CLOSECODE_DISCOUNTVAT) {
							$index++;
							$pdf->SetFillColor(255, 255, 255);

							$pdf->SetXY($posx, $posy + $height * $index);
							$pdf->MultiCell($width, $height, $outputlangs->transnoentities("EscompteOfferedShort"), $useborder, 'L', 1);
							$pdf->SetXY($posx + $width, $posy + $height * $index);
							$pdf->MultiCell($width2, $height, $cursymbolbefore . price($situationinvoice->total_ttc - $deja_regle - $creditnoteamount - $depositsamount, 0, $outputlangs) . $cursymbolafter, $useborder, 'R', 1);

							$resteapayer = 0;
						}

						$index++;
						$pdf->SetTextColorArray($textcolor);
						$pdf->SetFillColor(224, 224, 224);
						$pdf->SetXY($posx, $posy + $height * $index);
						$pdf->MultiCell($width, $height, $outputlangs->transnoentities("RemainderToPay"), $useborder, 'L', 1);
						$pdf->SetXY($posx + $width, $posy + $height * $index);
						$pdf->MultiCell($width2, $height, $cursymbolbefore . price($resteapayer, 0, $outputlangs) . $cursymbolafter, $useborder, 'R', 1);

						$pdf->SetFont('', '', $default_font_size - 1);
						$pdf->SetTextColorArray($textcolor);

						$index++;

						if ($deja_regle > 0) {
							$title = $outputlangs->transnoentities("PaymentsAlreadyDone");
							if ($situationinvoice->type == 2) $title = $outputlangs->transnoentities("PaymentsBackAlreadyDone");

							$pdf->SetFont('', '', $default_font_size - 3);
							$pdf->SetXY($posx, $posy + $height * $index);
							$pdf->MultiCell($width, $height, $title, 0, 'L', 0);

							$index++;

							$tab5_width = ($this->page_largeur - $this->marge_droite - $posx) / 5;

							$pdf->SetFont('', '', $default_font_size - 4);
							$pdf->SetXY($posx, $posy + $height * $index);
							$pdf->MultiCell($tab5_width, $height - 1, $outputlangs->transnoentities("Payment"), 0, 'L', 0);
							$pdf->SetXY($posx + $tab5_width, $posy + $height * $index);
							$pdf->MultiCell($tab5_width, $height - 1, $outputlangs->transnoentities("Date"), 0, 'L', 0);
							$pdf->SetXY($posx + $tab5_width * 2, $posy + $height * $index);
							$pdf->MultiCell($tab5_width, $height - 1, $outputlangs->transnoentities("Type"), 0, 'L', 0);
							$pdf->SetXY($posx + $tab5_width * 3, $posy + $height * $index);
							$pdf->MultiCell($tab5_width, $height - 1, $outputlangs->transnoentities("BankAccount"), 0, 'L', 0);
							$pdf->SetXY($posx + $tab5_width * 4, $posy + $height * $index);
							$pdf->MultiCell($tab5_width, $height - 1, $outputlangs->transnoentities("Amount"), 0, 'L', 0);

							$y = $height - 1;

							$pdf->SetFont('', '', $default_font_size - 4);
							
							require_once DOL_DOCUMENT_ROOT.'/compta/paiement/class/paiement.class.php';
							$paymentstatic = new Paiement($this->db);
							require_once DOL_DOCUMENT_ROOT.'/compta/bank/class/account.class.php';
							$bankaccountstatic = new Account($this->db);
							
							$sql = 'SELECT p.datep as dp, p.ref, p.num_paiement as num_payment, p.rowid, p.fk_bank,';
							$sql .= ' c.code as payment_code, c.libelle as payment_label,';
							$sql .= ' pf.amount,';
							$sql .= ' ba.rowid as baid, ba.ref as baref, ba.label, ba.number as banumber, ba.account_number, ba.fk_accountancy_journal, pf.multicurrency_amount';
							$sql .= ' FROM ' . MAIN_DB_PREFIX . 'paiement_facture as pf, ' . MAIN_DB_PREFIX . 'paiement as p';
							$sql .= ' LEFT JOIN ' . MAIN_DB_PREFIX . 'c_paiement as c ON p.fk_paiement = c.id';
							$sql .= ' LEFT JOIN ' . MAIN_DB_PREFIX . 'bank as b ON p.fk_bank = b.rowid';
							$sql .= ' LEFT JOIN ' . MAIN_DB_PREFIX . 'bank_account as ba ON b.fk_account = ba.rowid';
							$sql .= ' WHERE pf.fk_facture = ' . $situationinvoice->id . ' AND pf.fk_paiement = p.rowid';
							$sql .= ' AND p.entity IN (' . getEntity('invoice') . ')';
							$sql .= ' ORDER BY p.datep, p.tms';
							//print_r($sql);exit;
							$result = $this->db->query($sql);
							if ($result) {
								$num = $this->db->num_rows($result);
								$i = 0;
								if ($num > 0) {
									while ($i < $num) {
										$objp = $this->db->fetch_object($result);
									
										$paymentstatic->id = $objp->rowid;
										$paymentstatic->datepaye = $db->jdate($objp->dp);
										$paymentstatic->ref = $objp->ref;
										$paymentstatic->num_payment = $objp->num_payment;
										$paymentstatic->payment_code = $objp->payment_code;

									$pdf->SetXY($posx, $posy + $height * $index + $y);
									$pdf->MultiCell($tab5_width, $height - 1, $paymentstatic->ref, 0, 'L', 0);

									$pdf->SetXY($posx + $tab5_width, $posy + $height * $index + $y);
									$pdf->MultiCell($tab5_width, $height - 1, dol_print_date($db->jdate($objp->dp), 'day'), 0, 'L', 0);
									
									$label = ($langs->trans("PaymentType".$objp->payment_code) != ("PaymentType".$objp->payment_code)) ? $langs->trans("PaymentType".$objp->payment_code) : $objp->payment_label;
									$pdf->SetXY($posx + $tab5_width * 2, $posy + $height * $index + $y);
									$pdf->MultiCell($tab5_width, $height - 1, $label, 0, 'L', 0);

										if (!empty($conf->banque->enabled)) {
											$bankaccountstatic->id = $objp->baid;
											$bankaccountstatic->ref = $objp->baref;
											$bankaccountstatic->label = $objp->baref;
										}
									$pdf->SetXY($posx + $tab5_width * 3, $posy + $height * $index + $y);
									$pdf->MultiCell($tab5_width, $height - 1, $bankaccountstatic->label, 0, 'L', 0);

									$pdf->SetXY($posx + $tab5_width * 4, $posy + $height * $index + $y);
									$pdf->MultiCell($tab5_width, $height - 1, $cursymbolbefore . price($sign * (($conf->multicurrency->enabled && $object->multicurrency_tx != 1) ? $objp->multicurrency_amount : $objp->amount), 0, $outputlangs) . $cursymbolafter, 0, 'L', 0);
									//var_dump($objp->multicurrency_amount);exit;
									$i++;

									$y += ($height - 1);
									}
								}
							}
						}

						// Output Rect
						$pdf->SetDrawColor(128, 128, 128);
						$pdf->RoundedRect($this->marge_gauche, $posy, $tab_width, $height * $index + $y, $roundradius, $round_corner = '1111', '', $this->border_style, array());
						$posy += $height * $index + $y;

						$pageposafter = $pdf->getPage();
						if ($pageposafter > $pageposbefore)	// There is a pagebreak
						{
							$pdf->rollbackTransaction(true);

							$pageposafter = $pageposbefore;
							$pdf->AddPage('', '', true);
							if (!empty($tplidx)) $pdf->useTemplate($tplidx);
							if (empty($conf->global->MAIN_PDF_DONOTREPEAT_HEAD)) $this->_pagehead($pdf, $object, 0, $outputlangs);
							$pdf->setPage($pageposafter + 1);
							$pdf->setPageOrientation('', 1, 0);	// The only function to edit the bottom margin of current page to set it.

							$posy = $tab_top_newpage + 1;
						} else {
							$j++;
							$remain_to_pay -= ($sign * ($total_ht + (!empty($situationinvoice->remise) ? $situationinvoice->remise : 0)));

							$pdf->commitTransaction();
						}
					}

					$posy = $pdf->GetY() + 5;
					$pdf->SetTextColorArray($textcolor);
					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->SetXY($this->marge_gauche, $posy);
					$pdf->SetFillColor(224, 224, 224);
					$pdf->SetTextColorArray($textcolor);
					$label = $outputlangs->transnoentities("RemainderToBill");
					//$pdf->MultiCell($tab_width, 3, $label, 0, 'L', 1);
					$pdf->SetXY($this->marge_gauche, $posy);
					//$pdf->MultiCell($tab_width, 3, $cursymbolbefore . price($total_next_ht) . $cursymbolafter, 0, 'R', 0);

					$pdf->SetFont('', '', $default_font_size - 1);

					// Output Rect
					$pdf->SetDrawColor(128, 128, 128);
					//$pdf->RoundedRect($this->marge_gauche, $posy, $tab_width, $height, $roundradius, $round_corner = '1111', '', $this->border_style, array());

				}

				// Add PDF to be merged
				if (!empty($conf->global->ULTIMATEPDF_GENERATE_INVOICES_WITH_MERGED_PDF)) {
					dol_include_once('/ultimatepdf/class/documentmergedpdf.class.php');

					$already_merged = array();

					if (!empty($object->id) && !(in_array($object->id, $already_merged))) {
						// Find the desire PDF
						$filetomerge = new DocumentMergedPdf($this->db);
						$filetomerge->fetch_by_element($object);
						$already_merged[] = $object->id;

						// If PDF is selected and file is not empty
						if (count($filetomerge->lines) > 0) {
							foreach ($filetomerge->lines as $linefile) {
								if (!empty($linefile->id) && !empty($linefile->file_name)) {
									if (!empty($conf->facture->enabled))
										$filetomerge_dir = $conf->facture->dir_output . '/' . dol_sanitizeFileName($object->ref);

									$infile = $filetomerge_dir . '/' . $linefile->file_name;
									dol_syslog(get_class($this) . ':: $upload_dir=' . $filetomerge_dir, LOG_DEBUG);
									// If file really exists
									if (is_file($infile)) {
										$count = $pdf->setSourceFile($infile);
										// import all page
										for ($i = 1; $i <= $count; $i++) {
											// New page
											$pdf->AddPage();
											$tplIdx = $pdf->importPage($i);
											$pdf->useTemplate($tplIdx, 0, 0, $this->page_largeur);
											if (method_exists($pdf, 'AliasNbPages'))
												$pdf->AliasNbPages();
										}
									}
								}
							}
						}
					}
				}

				$pdf->Close();

				$pdf->Output($file, 'F');

				// Add pdfgeneration hook
				$hookmanager->initHooks(array('pdfgeneration'));
				$parameters = array('file' => $file, 'object' => $object, 'outputlangs' => $outputlangs);
				global $action;
				$reshook = $hookmanager->executeHooks('afterPDFCreation', $parameters, $this, $action); // Note that $action and $object may have been modified by some hooks
				if ($reshook < 0) {
					$this->error = $hookmanager->error;
					$this->errors = $hookmanager->errors;
				}

				if (!empty($conf->global->MAIN_UMASK))
					@chmod($file, octdec($conf->global->MAIN_UMASK));

				$this->result = array('fullpath' => $file);

				return 1;   // Pas d'erreur
			} else {
				$this->error = $langs->trans("ErrorCanNotCreateDir", $dir);
				return 0;
			}
		} else {
			$this->error = $langs->trans("ErrorConstantNotDefined", "FAC_OUTPUTDIR");
			return 0;
		}
		$this->error = $langs->trans("ErrorUnknown");

		unset($_SESSION['ultimatepdf_model']);

		return 0;   // Erreur par defaut
	}
}
