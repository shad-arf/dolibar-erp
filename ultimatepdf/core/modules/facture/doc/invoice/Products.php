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

trait UltimateInvoiceProducts
{
	/** Resolve each photo once per invoice, including products without an image. */
	private function invoicePhotos($lines)
	{
		global $conf;

		$photos = array();
		if (empty($conf->global->ULTIMATE_GENERATE_INVOICES_WITH_PICTURE)) {
			return $photos;
		}

		$paths = array();
		foreach ($lines as $index => $line) {
			if (empty($line->fk_product)) {
				continue;
			}
			$id = $line->fk_product;
			if (!array_key_exists($id, $paths)) {
				$paths[$id] = $this->findInvoicePhoto($id);
			}
			if ($paths[$id] !== null) {
				$photos[$index] = $paths[$id];
			}
		}
		return $photos;
	}

	private function findInvoicePhoto($id)
	{
		global $conf;

		$product = new Product($this->db);
		if ($product->fetch($id) <= 0) {
			return null;
		}
		$legacy = get_exdir($product->id, 2, 0, 0, $product, 'product').$product->id.'/photos/';
		$current = dol_sanitizeFileName($product->ref).'/';
		$folders = empty($conf->global->PRODUCT_USE_OLD_PATH_FOR_PHOTO) ? array($current, $legacy) : array($legacy, $current);
		foreach ($folders as $folder) {
			$dir = $conf->product->dir_output.'/'.$folder;
			foreach ($product->liste_photos($dir, 1) as $photo) {
				$thumbnail = empty($conf->global->CAT_HIGH_QUALITY_IMAGES) && !empty($photo['photo_vignette']);
				return $dir.($thumbnail ? $photo['photo_vignette'] : $photo['photo']);
			}
		}
		return null;
	}

	/** Keep only the fields needed for printing, not the entire Product object. */
	private function invoiceProductDetails($id, $showBarcode)
	{
		$product = new Product($this->db);
		if ($product->fetch($id) <= 0) {
			return null;
		}
		if ($showBarcode) {
			$product->fetch_barcode();
		}
		return (object) array(
			'barcode' => $product->barcode ?? '',
			'barcode_type_code' => $product->barcode_type_code ?? '',
			'country_code' => $product->country_code ?? '',
			'customcode' => $product->customcode ?? '',
		);
	}

	/** Draw optional product data identically on the first pass and after a page break. */
	private function drawProductExtras($pdf, $product, $outputlangs, $x, $width, $y, $fontSize, $showCountry, $showBarcode)
	{
		$countryY = $barcodeY = 0;
		if ($showCountry) {
			$pdf->SetFont('', '', $fontSize - 4);
			if (!empty($product->country_code)) {
				$text = empty($product->customcode) ? '' : $outputlangs->transnoentitiesnoconv('CustomCode').': '.$product->customcode.' - ';
				$text .= $outputlangs->transnoentitiesnoconv('CountryOrigin').': '.getCountry($product->country_code, 0, $this->db, $outputlangs, 0);
				$pdf->writeHTMLCell($width, 2, $x, $y, $text, 0, 0, false, true, 'L', true);
			}
			$countryY = $y + 2;
		}

		if ($showBarcode && !empty($product->barcode) && !empty($product->barcode_type_code)) {
			$styleBc = array(
				'position' => '',
				'align' => '',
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
			$type = $product->barcode_type_code;
			$digits = $product->barcode;
			if ($type != 'EAN13' || strlen($digits) <= 13) {
				if ($type == 'EAN13') {
					$digits = substr($digits, 0, 12);
					$digits .= get_ean13_key($digits);
				}
				$pdf->write1DBarcode($digits, $type, $x - 2, $y, '', 14, 0.4, $styleBc, 'L');
			}
			$barcodeY = max($countryY, $y) + 6;
		}
		return array($countryY, $barcodeY);
	}
}
