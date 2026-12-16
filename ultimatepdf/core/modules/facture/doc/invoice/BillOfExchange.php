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

trait UltimateInvoiceBillOfExchange
{
	function _pagelcr(&$pdf, $object, $posy, $outputlangs, $hidefreetext=0)
	{
		global $conf, $langs;

		if (!is_object($outputlangs)) $outputlangs = $langs;
		$outputlangs->load("ultimatepdf@ultimatepdf");

		$currency_code = $langs->getCurrencySymbol($conf->currency);

		$pdf->SetDrawColor(128, 128, 128);
		$style2 = array('width' => 0.3, 'cap' => 'butt', 'join' => 'miter', 'dash' => 0, 'color' => array(162, 162, 162));
		$curx = $this->marge_gauche;
		$cury = $posy + 30;
		$pdf->SetFont('zapfdingbats', '', 20);
		$pdf->SetXY(40, $cury - 5.7);
		$pdf->write(3, "!");
		$pdf->SetFont("Helvetica", '', 7);
		$pdf->Line(0, $cury, 210, $cury);
		$cury += 3;
		$pdf->SetXY(90, $cury);
		$pdf->Cell(100, 3, $outputlangs->transnoentities('DocLCR1'), 0, 1, 'L', 0);
		$cury += 3;
		$pdf->SetXY(90, $cury);
		$pdf->Cell(100, 3, $outputlangs->transnoentities('DocLCR2'), 0, 1, 'L', 0);
		$cury += 3;
		$pdf->SetXY(90, $cury);
		$pdf->Cell(100, 3, $outputlangs->transnoentities('DocLCR3'), 0, 1, 'L', 0);
		$cury += 3;
		$pdf->SetXY(90, $cury);
		$pdf->Cell(100, 3, $outputlangs->transnoentities('DocLCR4'), 0, 0, 'L', 0);

		// Sender properties
		$pdf->SetFont('helvetica', 'B', 8);
		$pdf->SetXY(130, $cury - 5);
		$carac_emetteur = $outputlangs->convToOutputCharset($this->emetteur->name);
		$carac_emetteur .= ($carac_emetteur ? "\n" : '') . $outputlangs->convToOutputCharset($this->emetteur->address);
		$carac_emetteur .= ($carac_emetteur ? "\n" : '') . $outputlangs->convToOutputCharset($this->emetteur->zip) . ' ' . $outputlangs->convToOutputCharset($this->emetteur->town);
		$carac_emetteur .= "\n";
		$pdf->MultiCell(50, 4, $carac_emetteur, 0, 'C');

		//Affichage code monnaie
		$pdf->SetXY(180, $cury);
		$pdf->SetFont('helvetica', '', 7);
		$pdf->Cell(18, 0, $outputlangs->transnoentities('DocLCR5'), 0, 1, 'C');
		$pdf->SetXY(180, $cury + 2.5);
		$pdf->SetFont('helvetica', 'B', 14);
		$pdf->Cell(18, 0, $currency_code, 0, 0, 'C');

		//Affichage lieu / date
		$cury += 5;
		$pdf->SetXY(5, $cury);
		$pdf->SetFont('helvetica', '', 8);
		$pdf->Cell(2, 0, "A", 0, 1, 'C');
		$pdf->SetXY(20, $cury);
		$pdf->SetFont('helvetica', 'B', 8);
		$pdf->Cell(15, 0, $outputlangs->convToOutputCharset($this->emetteur->town), 0, 1, 'C');
		$pdf->SetXY(45, $cury);
		$pdf->SetFont('helvetica', '', 8);
		$pdf->Cell(2, 0, ", le", 0, 1, 'C');

		// Row
		$curx = 43;
		$largeur_cadre = 5;
		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre + 5, $cury, $style2);
		$pdf->Line($curx + $largeur_cadre + 5, $cury, $curx + $largeur_cadre + 5, $cury + 2, $style2);
		$pdf->Line($curx + $largeur_cadre + 4, $cury + 2, $curx + $largeur_cadre + 6, $cury + 2, $style2);
		$pdf->Line($curx + $largeur_cadre + 4, $cury + 2, $curx + $largeur_cadre + 5, $cury + 3, $style2);
		$pdf->Line($curx + $largeur_cadre + 6, $cury + 2, $curx + $largeur_cadre + 5, $cury + 3, $style2);

		//Affichage de toute la ligne qui commence par "montant pour controle" ...
		$curx = $this->marge_gauche;
		$cury += 5;
		$hauteur_cadre = 6;
		$largeur_cadre = 27;
		$pdf->SetXY($curx, $cury - 1);
		$pdf->SetFont('helvetica', '', 7);
		$pdf->Cell($largeur_cadre, 0, $outputlangs->transnoentities('DocLCR6'), 0, 0, 'C');
		$pdf->Line($curx, $cury, $curx, $cury + $hauteur_cadre);
		$pdf->Line($curx, $cury + $hauteur_cadre, $curx + $largeur_cadre, $cury + $hauteur_cadre);
		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre, $cury + $hauteur_cadre);
		$pdf->SetXY($curx, $cury + 2.5);
		$pdf->SetFont('helvetica', 'B', 8);
		$pdf->Cell($largeur_cadre, 0, price($object->total_ttc), 0, 0, 'C');

		$curx = $curx + $largeur_cadre + 5;
		$hauteur_cadre = 6;
		$largeur_cadre = 25;
		$pdf->SetXY($curx, $cury - 1);
		$pdf->SetFont('helvetica', '', 7);
		$pdf->Cell($largeur_cadre, 0, $outputlangs->transnoentities('DocLCR7'), 0, 0, 'C');
		$pdf->Line($curx, $cury, $curx, $cury + $hauteur_cadre);
		$pdf->Line($curx, $cury + $hauteur_cadre, $curx + $largeur_cadre, $cury + $hauteur_cadre);
		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre, $cury + $hauteur_cadre);
		$pdf->SetXY($curx, $cury + 2.5);
		$pdf->SetFont('helvetica', 'B', 8);
		$pdf->Cell($largeur_cadre, 0, dol_print_date($object->date, "day", false, $outputlangs), 0, 0, 'C');

		$curx = $curx + $largeur_cadre + 5;
		$hauteur_cadre = 6;
		$largeur_cadre = 25;
		$pdf->SetXY($curx, $cury - 1);
		$pdf->SetFont('helvetica', '', 7);
		$pdf->Cell($largeur_cadre, 0, $outputlangs->transnoentities('DocLCR8'), 0, 0, 'C');
		$pdf->Line($curx, $cury, $curx, $cury + $hauteur_cadre);
		$pdf->Line($curx, $cury + $hauteur_cadre, $curx + $largeur_cadre, $cury + $hauteur_cadre);
		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre, $cury + $hauteur_cadre);
		$pdf->SetXY($curx, $cury + 2.5);
		$pdf->SetFont('helvetica', 'B', 8);
		$pdf->Cell($largeur_cadre, 0, dol_print_date($object->date_lim_reglement, "day"), 0, 0, 'C');

		$curx = $curx + $largeur_cadre + 5;
		$hauteur_cadre = 6;
		$largeur_cadre = 75;
		$pdf->SetXY($curx, $cury - 1);
		$pdf->SetFont('helvetica', '', 7);
		$pdf->Cell($largeur_cadre, 0, $outputlangs->transnoentities('DocLCR9'), 0, 0, 'C');

		$largeurportioncadre = 30;
		$pdf->Line($curx, $cury, $curx, $cury + $hauteur_cadre);
		$pdf->Line($curx, $cury + $hauteur_cadre, $curx + $largeurportioncadre, $cury + $hauteur_cadre);
		$curx += $largeurportioncadre;
		$pdf->Line($curx, $cury + 2, $curx, $cury + $hauteur_cadre);

		$curx += 10;
		$largeurportioncadre = 6;
		$pdf->Line($curx, $cury + 2, $curx, $cury + $hauteur_cadre);
		$pdf->Line($curx, $cury + $hauteur_cadre, $curx + $largeurportioncadre, $cury + $hauteur_cadre);
		$curx += $largeurportioncadre;
		$pdf->Line($curx, $cury + 2, $curx, $cury + $hauteur_cadre);

		$curx += 3;
		$largeurportioncadre = 6;
		$pdf->Line($curx, $cury + 2, $curx, $cury + $hauteur_cadre);
		$pdf->Line($curx, $cury + $hauteur_cadre, $curx + $largeurportioncadre, $cury + $hauteur_cadre);
		$curx += $largeurportioncadre;
		$pdf->Line($curx, $cury + 2, $curx, $cury + $hauteur_cadre);

		$curx += 3;
		$largeurportioncadre = 12;
		$pdf->Line($curx, $cury + 2, $curx, $cury + $hauteur_cadre);
		$pdf->Line($curx, $cury + $hauteur_cadre, $curx + $largeurportioncadre, $cury + $hauteur_cadre);
		$curx += $largeurportioncadre;
		$pdf->Line($curx, $cury, $curx, $cury + $hauteur_cadre);

		$curx += 3;
		$hauteur_cadre = 6;
		$largeur_cadre = 30;
		$pdf->SetXY($curx, $cury - 1);
		$pdf->SetFont('helvetica', '', 7);
		$pdf->Cell($largeur_cadre, 0, $outputlangs->transnoentities('DocLCR10'), 0, 0, 'C');
		$pdf->Line($curx, $cury, $curx, $cury + $hauteur_cadre);
		$pdf->Line($curx, $cury + $hauteur_cadre, $curx + $largeur_cadre, $cury + $hauteur_cadre);
		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre, $cury + $hauteur_cadre);
		$pdf->SetXY($curx, $cury + 2.5);
		$pdf->SetFont('helvetica', 'B', 8);
		$pdf->Cell($largeur_cadre, 0, price($object->total_ttc), 0, 0, 'C');

		$cury = $cury + $hauteur_cadre + 3;
		$curx = 20;
		$hauteur_cadre = 4;
		$largeur_cadre = 70;
		$pdf->Line($curx, $cury, $curx, $cury + $hauteur_cadre);
		$pdf->Line($curx, $cury, $curx + $largeur_cadre / 5, $cury);
		$pdf->Line($curx, $cury + $hauteur_cadre, $curx + $largeur_cadre / 5, $cury + $hauteur_cadre);

		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre, $cury + $hauteur_cadre);
		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre * 4 / 5, $cury);
		$pdf->Line($curx + $largeur_cadre, $cury + $hauteur_cadre, $curx + $largeur_cadre * 4 / 5, $cury + $hauteur_cadre);
		$pdf->SetXY($curx, $cury);
		$pdf->SetFont('helvetica', 'B', 8);
		$pdf->Cell($largeur_cadre, 1, $outputlangs->convToOutputCharset($object->ref), 0, 0, 'C');

		$curx = $curx + $largeur_cadre + 15;
		$largeur_cadre = 50;
		$pdf->Line($curx, $cury, $curx, $cury + $hauteur_cadre);
		$pdf->Line($curx, $cury, $curx + $largeur_cadre / 5, $cury);
		$pdf->Line($curx, $cury + $hauteur_cadre, $curx + $largeur_cadre / 5, $cury + $hauteur_cadre);

		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre, $cury + $hauteur_cadre);
		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre * 4 / 5, $cury);
		$pdf->Line($curx + $largeur_cadre, $cury + $hauteur_cadre, $curx + $largeur_cadre * 4 / 5, $cury + $hauteur_cadre);
		$pdf->SetXY($curx, $cury + 2);
		$pdf->SetFont('helvetica', 'B', 8);
		//$pdf->Cell($largeur_cadre, 0, "R�f ",0,0,C);

		$curx = $curx + $largeur_cadre + 10;
		$largeur_cadre = 30;
		$pdf->Line($curx, $cury, $curx, $cury + $hauteur_cadre);
		$pdf->Line($curx, $cury, $curx + $largeur_cadre / 5, $cury);
		$pdf->Line($curx, $cury + $hauteur_cadre, $curx + $largeur_cadre / 5, $cury + $hauteur_cadre);

		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre, $cury + $hauteur_cadre);
		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre * 4 / 5, $cury);
		$pdf->Line($curx + $largeur_cadre, $cury + $hauteur_cadre, $curx + $largeur_cadre * 4 / 5, $cury + $hauteur_cadre);
		$pdf->SetXY($curx, $cury + 2);
		$pdf->SetFont('helvetica', 'B', 8);

		// RIB thirdparty
		$cury = $cury + $hauteur_cadre + 3;
		$largeur_cadre = 70;
		$hauteur_cadre = 6;
		$sql = "SELECT rib.fk_soc, rib.domiciliation, rib.code_banque, rib.code_guichet, rib.number, rib.cle_rib";
		$sql .= " FROM " . MAIN_DB_PREFIX . "societe_rib as rib";
		$sql .= " WHERE rib.fk_soc = " . $object->thirdparty->id;
		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			while ($i <= $num) {
				$cpt = $this->db->fetch_object($resql);

				$curx = $this->marge_gauche;
				$pdf->Line($curx, $cury, $curx + $largeur_cadre, $cury);
				$pdf->Line($curx, $cury, $curx, $cury + $hauteur_cadre);
				$pdf->Line($curx + 22, $cury, $curx + 22, $cury + $hauteur_cadre - 2);
				$pdf->Line($curx + 35, $cury, $curx + 35, $cury + $hauteur_cadre - 2);
				$pdf->Line($curx + 60, $cury, $curx + 60, $cury + $hauteur_cadre - 2);
				$pdf->Line($curx + 70, $cury, $curx + 70, $cury + $hauteur_cadre);
				$pdf->SetXY($curx + 5, $cury + $hauteur_cadre - 5);
				$pdf->SetFont('helvetica', 'B', 8);
				if ($cpt->code_banque && $cpt->code_guichet && $cpt->number && $cpt->cle_rib)
					$pdf->Cell($largeur_cadre, 1, $cpt->code_banque . "             " . $cpt->code_guichet . "         " . $cpt->number . "        " . $cpt->cle_rib, 0, 0, 'L');
				$pdf->SetXY($curx, $cury + $hauteur_cadre - 1);
				$pdf->SetFont('helvetica', '', 6);
				$pdf->Cell($largeur_cadre, 1, $outputlangs->transnoentities('DocLCR11') . '    ' .    $outputlangs->transnoentities('DocLCR12') . '        ' .          $outputlangs->transnoentities('DocLCR13') . '            ' .            $outputlangs->transnoentities('DocLCR14'), 0, 0, 'L');
				$curx = 150;
				$largeur_cadre = 55;
				$pdf->SetXY($curx, $cury - 1);
				$pdf->SetFont('helvetica', '', 6);
				$pdf->Cell($largeur_cadre, 1, $outputlangs->transnoentities('DocLCR15'), 0, 0, 'C');
				$pdf->SetXY($curx, $cury + 2);
				$pdf->SetFont('helvetica', 'B', 8);
				if ($cpt->domiciliation)
					$pdf->Cell($largeur_cadre, 5, $outputlangs->convToOutputCharset($cpt->domiciliation), 1, 0, 'C');
				$i++;
			}
		}
		//
		$cury = $cury + $hauteur_cadre + 3;
		$curx = $this->marge_gauche;
		$largeur_cadre = 20;
		$pdf->SetXY($curx, $cury);
		$pdf->SetFont('helvetica', '', 6);
		$pdf->Cell($largeur_cadre, 1, $outputlangs->transnoentities('DocLCR16'), 0, 0, 'L');
		// Row
		$pdf->Line($curx + $largeur_cadre, $cury, $curx + $largeur_cadre + 5, $cury);
		$pdf->Line($curx + $largeur_cadre + 5, $cury, $curx + $largeur_cadre + 5, $cury + 2);
		$pdf->Line($curx + $largeur_cadre + 4, $cury + 2, $curx + $largeur_cadre + 6, $cury + 2);
		$pdf->Line($curx + $largeur_cadre + 4, $cury + 2, $curx + $largeur_cadre + 5, $cury + 3);
		$pdf->Line($curx + $largeur_cadre + 6, $cury + 2, $curx + $largeur_cadre + 5, $cury + 3);

		//Coordonnees du tire
		$curx += 50;
		$largeur_cadre = 20;
		$hauteur_cadre = 4;
		$pdf->SetXY($curx, $cury);
		$pdf->SetFont('helvetica', '', 6);
		$pdf->MultiCell($largeur_cadre, $hauteur_cadre, "Nom \n et Adresse \n" . $outputlangs->transnoentities('DocLCR17'), 0, 'R');
		$pdf->SetXY($curx + $largeur_cadre + 2, $cury);
		$pdf->SetFont('helvetica', 'B', 8);
		$arrayidcontact = $object->getIdContact('external', 'BILLING');
		$carac_client = $outputlangs->convToOutputCharset($object->thirdparty->name);
		$carac_client .= "\n" . $outputlangs->convToOutputCharset($object->thirdparty->address);
		$carac_client .= "\n" . $outputlangs->convToOutputCharset($object->thirdparty->zip) . " " . $outputlangs->convToOutputCharset($object->thirdparty->town) . "\n";
		$pdf->MultiCell($largeur_cadre * 2.5, $hauteur_cadre, $carac_client, 1, 'C');
		//No Siren
		$pdf->SetXY($curx, $cury + 16);
		$pdf->SetFont('helvetica', '', 6);
		$pdf->MultiCell($largeur_cadre, 4, $outputlangs->transnoentities('DocLCR18'), 0, 'R');
		$pdf->SetXY($curx + $largeur_cadre + 2, $cury + 16);
		$pdf->SetFont('helvetica', 'B', 8);
		$pdf->MultiCell($largeur_cadre * 2.5, 4, $outputlangs->convToOutputCharset($object->thirdparty->idprof1), 1, 'C');
		//signature du tireur
		$pdf->SetXY($curx + $largeur_cadre * 5, $cury);
		$pdf->SetFont('helvetica', '', 6);
		$pdf->MultiCell($largeur_cadre * 2, 4, $outputlangs->transnoentities('DocLCR19'), 0, 'C');

		$pdf->Line(0, (int)$this->page_hauteur - (int)$this->marge_basse, (int)$this->page_largeur, (int)$this->page_hauteur - (int)$this->marge_basse);
		$pdf->SetXY($this->page_largeur - 65, $this->page_hauteur - $this->marge_basse - 3);
		$pdf->SetFont('helvetica', '', 6);
		$pdf->MultiCell(50, 4, $outputlangs->transnoentities('DocLCR20'), 0, 'R');
	}
}
