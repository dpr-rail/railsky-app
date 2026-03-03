<?php
/**
 * Example.php
 *
 * @since 4.1.1
 *
 * To view this example you need a native SVG viewer or plug-in.
 * Try Mozilla http://www.mozilla.org/svg/ or Adobe http://www.adobe.com/svg/.
 */
	require('../includes/prepend.inc.php');		/* if you DO NOT have "includes/" in your include_path */
$streckeid=$_GET["strecke"];
$strecke=Strecke::Load($streckeid);
if(!$strecke)
	QApplication::Redirect("index.php");

$elemente=Element::LoadArrayByStreckeIdStreckeAktiv($strecke->IdStrecke,1,QQ::Clause(QQ::OrderBy(QQN::Element()->StartStreckenkilometerElement)));
$end1=0;

$streckenendeelement=null;
	if(Element::CountByElementtypIdElementtypStreckeIdStrecke(29,$strecke->IdStrecke)==1){
		$streckenendeelement=Element::LoadSingleByElementtypIdElementtypStreckeIdStrecke(29,$strecke->IdStrecke);

	}
        elseif(Element::CountByElementtypIdElementtypStreckeIdStrecke(28,$strecke->IdStrecke)==2){
            $streckenendeelementar=Element::LoadArrayByStreckeIdStreckeElementtypIdElementtyp($strecke->IdStrecke,28,QQ::Clause(QQ::OrderBy(QQN::Element()->StartStreckenkilometerElement)));
            $streckenendeelement=end($streckenendeelementar);
        }
        //print_r_html($streckenendeelement);exit();
if(count($elemente)>=2 &&$streckenendeelement!=null){
	$anzahlseiten=ceil($streckenendeelement->StartStreckenkilometerElement)-floor($elemente[0]->StartStreckenkilometerElement);
	$start=$elemente[0]->StartStreckenkilometerElement;
	$end1=$streckenendeelement->StartStreckenkilometerElement;
	//print_r($anzahlseiten);exit;

	}

//$anzahlseiten=1;
// *** Define the path to the SVG class dir. ***
define("SVG_CLASS_BASE",
        __PHP_ASSETS__."/svg/");

// Include the class files.
require_once(__DOCROOT__.SVG_CLASS_BASE."Svg.php");
$svgheight=1500;
$svgwidth=2050;
print_r("<html><body>");


for($i=0;$i<$anzahlseiten;$i++){
	// Create an instance of SvgDocument. All other objects will be added to this
	// instance for printing.
	// Set the w&h of the viewport.
	$svg = new SvgDocument($svgwidth, $svgheight);
	//$svg->printHeader();

	// Create an instance of SvgGroup.
	// Set the style, transforms for child objects.
	$gframe =& new SvgGroup("stroke:black;fill:white", "translate(5 5)");


	// Add a parent to the g instance.
	$gframe->addParent($svg);
	// The same results can be accomplished by making g a child of the svg.
	//$svg->addChild($g);

	// Planrahmen erzeugen
	$rectframe=new SvgRect("0","0",$svgwidth-10,$svgheight-10,"fill:white");
	$gframe->addChild($rectframe);
	$rectframe1=new SvgRect("5","5",$svgwidth-20,$svgheight-20,"fill:none");
	$gframe->addChild($rectframe1);


	//Plankopf erzeugen
	//$factor2=($i+1)*625;
	//exit($factor2);
	$headframe =& new SvgGroup("stroke:black", "translate(1440 1240)");


	// Add a parent to the g instance.
	$headframe->addParent($svg);
	// The same results can be accomplished by making g a child of the svg.
	//$svg->addChild($g);

	// Plankopf erzeugen
	$headframe1=new SvgRect("0","0",600,250,"fill:none");
	$headframe->addChild($headframe1);

	$text = new SvgText("20", "40", "Streckenband",
	                    "font-size:20;font-style:normal;font-weight:bold;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial", "");
	// Make the text a child of g.
	$headframe->addChild($text);

	$text3 = new SvgText("20", "90", $strecke->__toString(),
	                    "font-size:25;font-style:normal;font-weight:bold;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial", "");
	// Make the text a child of g.
	$headframe->addChild($text3);
    $vollstaendig=0;
	if($i==0){//falls ich auf der ersten Seite bin...
		$kilometer=$start;
		if($start==0){//wenn Anfangselement genau auf km 0,0 liegt
			$ende=1;
		}
		elseif(is_integer($start)==true){//wenn das Anfangselement auf z.B. Km 1,000 liegt
			$ende=$start+1;
		}
		else{
			$ende=ceil($start);//sonst muss ich mir mein Ende mit aufrunden schaffen
			
		}

	}
	elseif($i==$anzahlseiten){//falls ich an der letzten Seite bin
			//$kilometer=$end1;
			$kilometer=$ende;
			$ende=$end1;
		}
	else{//zwischen Start- und Endeblatt
		$vollstaendig=1;
		$kilometer=$ende;
		$ende=$kilometer+1;//schonmal ein bisschen vorarbeiten

	}
	//exit($ende);


	$kilometer=number_format($kilometer,3);
	$ende=number_format($ende,3);
	$elementliste=Element::LoadArrayByStreckeIdStreckeStationierungStartAktiv($strecke->IdStrecke,$kilometer ,$ende,1 );
//exit($ende);
	$text4 =& new SvgText("20", "130", "km ".$kilometer." - km ".$ende,
	                    "font-size:18;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial", "");
	// Make the text a child of g.
	$headframe->addChild($text4);

	$text1 = new SvgText("20", "180", "© RSE Rhein-Sieg-Eisenbahn GmbH, Daniel Preis",
	                    "font-size:15;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial", "");
	// Make the text a child of g.
	$headframe->addChild($text1);

	$line=new SvgLine("0","200","600","200");
	$headframe->addChild($line);
	$captionpages=($anzahlseiten ==1 )?" Seite":" Seiten";
	$text2 =& new SvgText("20", "230", "Seite ".($i+1)." von " . $anzahlseiten. $captionpages.", Stand: ".date("d.m.Y"),
	                    "font-size:18;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial", "");
	$headframe->addChild($text2);

	$mapframe =& new SvgGroup("stroke:black", "translate(10 10)");
	$mapframe->addParent($svg);

	drawTrack($mapframe,$kilometer,$ende,$streckenendeelement,$vollstaendig);
	$output=0;
	$additionalstring="";
	$buezaehler=0;
	if(!$streckenendeelement){
		exit("Kein Streckenende definiert!");
	}
	foreach($elementliste as $element){
		if($element->ElementtypIdElementtyp==23)
			$buezaehler++;
		if($element->StartStreckenkilometerElement<=$streckenendeelement->StartStreckenkilometerElement)
			$additionalstring.=Draw($element,$mapframe,$output,$buezaehler);

	}

	$str=$svg->returnStart();
	$str.=$svg->returnElement($additionalstring);

	//$str.=
	//$str.=$additionalstring;
	$f=fopen(__DOCROOT__.__SUBDIRECTORY__."/tmp/test$i.svg","w");
	fwrite($f,$str);
	fclose($f);

echo('<iframe src="../tmp/test'.$i.'.svg" name="Name"
   width="2050px" height="1500px">
Inhalt bei Nichtanzeige
</iframe>');

}
print_r("</body></html>");

function Draw($element,$mapframe,$output,$buezaehler){
//print_r($element->ElementtypIdElementtypObject);exit();
	switch($element->ElementtypIdElementtypObject->ElementkategorieTypeIdElementkategorie){
		case 5:
			return drawStation($element);
			break;
		case 4:
			return drawCrossing($element,$mapframe,$buezaehler);
			break;
		case 3:
		switch($element->ElementtypIdElementtyp){
			case 12:
				switch(Bruecke::Load($element->IdElement)->IsEisenbahntoplevelBruecke){
					case 0:
						return drawBridge($element,$mapframe);;
						break;
					case 1:
						return drawBridgeNotTop($element,$mapframe);;
						break;
					default:
						;
				} // switch

				break;
			case 14:
				drawTunnel($element,$mapframe);
				break;
                        case 13:
				return drawDurchlass($element,$mapframe);
				break;
			default:
				;
		} // switch
			;
			break;

		case 1:
			switch($element->ElementtypIdElementtyp){
				case 5: //WEiche
					if($element->IsGegenrichtung==0 && $element->LinksrechtsElement==0){
								return DrawSwitchLinksRichtung($element);
								}
					elseif($element->IsGegenrichtung==0 && $element->LinksrechtsElement==1)
						{
							return DrawSwitchRechtsRichtung($element);
						}
					elseif($element->IsGegenrichtung==1 && $element->LinksrechtsElement==0)
					{
						return DrawSwitchLinksGegenrichtung($element);
					}
					elseif($element->IsGegenrichtung==1 && $element->LinksrechtsElement==1)
					{			return DrawSwitchRechtsGegenrichtung($element);

						}
					break;

				case 6: //Gleissperre
					;
					break;
				case 7:
					switch(Signalisierung::Load($element->IdElement)->SignaltypIdSignaltyp){
						case 1://Lf6
							if($element->IsGegenrichtung==0)
								return DrawLf6Richtung($element);
							else
								return DrawLf6Gegenrichtung($element);
							break;
						case 2://Lf7
							if($element->IsGegenrichtung==0)
								return DrawLf7Richtung($element);
							else
								return DrawLf7Gegenrichtung($element);
							break;
						case 3://Lf7+BÜ
							if($element->IsGegenrichtung==0)
								return DrawLf7BURichtung($element);
							else
								return DrawLf7BUGegenrichtung($element);
							break;
						case 4://Ne1
							if($element->IsGegenrichtung==0)
								return DrawNe1Richtung($element);
							else
								return DrawNe1Gegenrichtung($element);
							break;
						case 5://P-Tafel
							if($element->IsGegenrichtung==0)
								return DrawPRichtung($element);
							else
								return DrawPGegenrichtung($element);
							break;
						case 6://P-Tafel+Wiederholer
							if($element->IsGegenrichtung==0)
								return DrawPDoppelpunktRichtung($element);
							else
								return DrawPDoppelpunktGegenrichtung($element);
							break;
						case 7://H-Tafel
							if($element->IsGegenrichtung==0)
								return DrawHRichtung($element);
							else
								return DrawHGegenrichtung($element);
							break;
						case 8://Vorsignaltafel
							if($element->IsGegenrichtung==0)
								return DrawNe2Richtung($element);
							else
								return DrawNe2Gegenrichtung($element);
							break;
						case 9://Überwachersignal
							if($element->IsGegenrichtung==0)
								return DrawUESRichtung($element);
							else
								return DrawUESGegenrichtung($element);
							break;
						case 10://Einschaltkontakt
							if($element->IsGegenrichtung==0)
								return DrawKontaktRichtung($element);
							else
								return DrawKontaktGegenrichtung($element);
							break;
						case 11://Handeinschaltung
							if($element->IsGegenrichtung==0)
								return DrawHandeinschaltungRichtung($element);
							else
								return DrawHandeinschaltungGegenrichtung($element);
							break;
						case 12://Rautentafel
							if($element->IsGegenrichtung==0)
								return DrawRautentafelRichtung($element);
							else
								return DrawRautentafelGegenrichtung($element);
							break;
						case 13://P-Tafel vor Haltepunkten
							if($element->IsGegenrichtung==0)
								return DrawPHpRichtung($element);
							else
								return DrawPHpGegenrichtung($element);
							break;
						case 14://Rangierhalttafel
							if($element->IsGegenrichtung==0)
								return DrawRa10Richtung($element);
							else
								return DrawRa10Gegenrichtung($element);
							break;
                                               /* case 15://Hauptsignal
							if($element->IsGegenrichtung==0)
								//return DrawRa10Richtung($element);
							else
								//return DrawRa10Gegenrichtung($element);
							break;
                                                */
                                                case 16://Überwachersignalwiederholer
							if($element->IsGegenrichtung==0)
								return DrawUESWhRichtung($element);
							else
								return DrawUESWhGegenrichtung($element);
							break;
                                                case 17://Schienenkontakt
							if($element->IsGegenrichtung==0)
								return DrawSchienenkontaktRichtung($element);
							else
								return DrawSchienenkontaktGegenrichtung($element);
							break;
						default:
							;
					} // switch


					;
					break;
				case 8: //Prellbock
					if($element->IsGegenrichtung==0)
						return DrawBufferstopRichtung($element);
					else
						return DrawBufferstopGegenrichtung($element);
					;
					break;
				case 27: //Bahnsteig
					if($element->IsGegenrichtung==0)
						return DrawBahnsteigRichtung($element,$mapframe);
					else
						return DrawBahnsteigGegenrichtung($element,$mapframe);
					;
					break;
				case 28:
						return DrawGrenze($element);
					;
					break;
				default:
					;
			} // switch
			;
			break;
		case 3:
			;
			break;
		default:
			;
	} // switch
}
function DrawBahnsteigRichtung($element,$mapframe){
	$endelinie=2000-60;
	$diff=$endelinie-50;

	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$tick2=50+$diff*($element->EndeStreckenkilometerElement-floor($element->EndeStreckenkilometerElement));
$tick=str_ireplace(",","." ,$tick );
$tick2=str_ireplace(",","." ,$tick2 );


	$line=&new SvgLine($tick,"675",$tick2,"675","stroke:green;stroke-width:2;fill:none;");
	$mapframe->addChild($line);
	$line=&new SvgLine($tick,"675",$tick,"700","stroke:green;stroke-width:2;fill:none;");
	$mapframe->addChild($line);
	$line=&new SvgLine($tick2,"675",$tick2,"700","stroke:green;stroke-width:2;fill:none;");
	$mapframe->addChild($line);


	$t=utf8_decode($element->__toString());
	$text=&new SvgText($tick,"720",$t,"font-size:15;font-style:normal;font-weight:normal;fill:green;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial");
	$mapframe->addChild($text);
	$t='km '.number_format($element->StartStreckenkilometerElement,3);
	$text=&new SvgText($tick,"750",$t,"font-size:15;font-style:normal;font-weight:normal;fill:green;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial");
	$mapframe->addChild($text);

}
function DrawBahnsteigGegenrichtung($element,$mapframe){
	$endelinie=2000-60;
	$diff=$endelinie-50;

	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$tick2=50+$diff*($element->EndeStreckenkilometerElement-floor($element->EndeStreckenkilometerElement));
$tick=str_ireplace(",","." ,$tick );
$tick2=str_ireplace(",","." ,$tick2 );


	$line=&new SvgLine($tick,"550",$tick2,"550","stroke:green;stroke-width:2;fill:none;");
	$mapframe->addChild($line);
	$line=&new SvgLine($tick,"525",$tick,"550","stroke:green;stroke-width:2;fill:none;");
	$mapframe->addChild($line);
	$line=&new SvgLine($tick2,"525",$tick2,"550","stroke:green;stroke-width:2;fill:none;");
	$mapframe->addChild($line);


	$t=utf8_decode($element->__toString());
	$text=&new SvgText($tick,"500",$t,"font-size:15;font-style:normal;font-weight:normal;fill:green;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial");
	$mapframe->addChild($text);
	$t='km '.number_format($element->StartStreckenkilometerElement,3);
	$text=&new SvgText($tick,"480",$t,"font-size:15;font-style:normal;font-weight:normal;fill:green;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial");
	$mapframe->addChild($text);

}
function DrawGrenze($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=550;
	$tick=str_ireplace(",","." ,$tick );
	$x=$tick;
	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">
		      <line
       x1="0"
       y1="-500"
       x2="0"
       y2="500"
       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:5;stroke-opacity:1"
       id="line79" />
    <text
       x="-419.54016"
       y="-154.14825"
       transform="matrix(0,-1,1,0,0,0)"
       id="text2394"
       xml:space="preserve"
       style="font-size:18px;font-style:normal;font-weight:bold;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-419.54016"
         y="-90.377754"
         id="tspan2396"><tspan
   x="-419.54016"
   y="-13.377758"
   id="tspan2398"
   style="font-size:18px;font-style:normal;font-weight:bold;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">    </tspan>'.$element->__toString().'; km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>


		     </g></a>
	';
}
function DrawHandeinschaltungRichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=850;
	$tick=$tick-88;
	$tick=str_ireplace(",","." ,$tick );
	$texter= '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')"
		     id="layer1">

<g
       id="g4003"
       transform="matrix(0.45073744,0,0,0.45073744,49.41425,69.309089)">
      <rect
         y="16.647896"
         x="68.85714"
         height="71.428574"
         width="105.71429"
         id="rect3229"
         style="color:#000000;fill:#ffffff;fill-opacity:1;fill-rule:nonzero;stroke:#000000;stroke-width:2;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none;stroke-dashoffset:0;marker:none;visibility:visible;display:inline;overflow:visible;enable-background:accumulate" />
      <path
         id="path2566-0-5-6-1-6-3"
         d="m 99.112207,73.885355 c -1.2692,-0.28027 -2.2253,-0.84879 -3.4001,-2.02167 -2.0235,-2.02012 -3.565,-5.08099 -4.6135,-9.16075 -2.4725,-9.61988 -1.1441,-21.70563 3.0798,-28.021599 0.6568,-0.98218 1.7532,-2.18518 2.4878,-2.72973 1.925,-1.42696 4.068103,-1.56874 6.073603,-0.4018 0.8348,0.48571 2.3657,2.02797 3.0812,3.10391 1.0102,1.51921 2.0517,3.82489 2.7046,5.98774 2.1488,7.117879 2.154,16.331969 0.013,23.377799 -0.6767,2.22703 -1.7051,4.50988 -2.7177,6.03267 -0.7161,1.07697 -2.2467,2.61855 -3.0812,3.10339 -1.1138,0.64709 -2.6256,0.95133 -3.627603,0.73004 z m 1.687203,-2.54117 c 0.2475,-0.24749 0.2915,-0.36203 0.2915,-0.75897 0,-0.40237 -0.043,-0.51042 -0.3081,-0.77554 -0.2651,-0.26512 -0.3731,-0.30804 -0.7755,-0.30804 -0.402403,0 -0.510403,0.0429 -0.775503,0.30804 -0.2641,0.26409 -0.3081,0.37392 -0.3081,0.76976 0,0.48435 0.2402,0.86719 0.6596,1.0514 0.3523,0.15474 0.905003,0.0245 1.216103,-0.28665 z m 4.1486,-10.29918 c -0.1738,-0.53119 -1.0982,-3.31904 -2.0541,-6.19524 -1.6982,-5.10958 -1.7334,-5.23136 -1.535,-5.31319 0.8189,-0.33771 1.3114,-0.64952 1.804,-1.14209 1.8118,-1.81177 1.8118,-4.68787 0,-6.49963 -1.8118,-1.811769 -4.687903,-1.811769 -6.499703,0 -1.7899,1.78995 -1.8113,4.66441 -0.048,6.45416 0.5968,0.60573 1.14,0.94256 1.9081,1.18313 0.298,0.0933 0.5418,0.19413 0.5418,0.22399 0,0.0299 -0.9116,2.7884 -2.0258,6.1301 -1.1142,3.3417 -2.0259,6.08679 -2.0259,6.1002 0,0.0134 2.3064,0.0244 5.125403,0.0244 l 5.1254,0 -0.3162,-0.9658 z m -3.9602,-26.259829 c 0.2475,-0.24748 0.2915,-0.36202 0.2915,-0.75897 0,-0.40236 -0.043,-0.51041 -0.308,-0.77553 -0.2651,-0.26513 -0.3732,-0.30804 -0.7756,-0.30804 -0.402303,0 -0.510403,0.0429 -0.775503,0.30804 -0.2641,0.26408 -0.308,0.37392 -0.308,0.76975 0,0.48436 0.2401,0.86719 0.6595,1.0514 0.352303,0.15474 0.905003,0.0245 1.216103,-0.28665 z"
         style="fill:#000000" />
      <path
         id="path2566-0-5-6-1-6-3-1"
         d="m 141.96935,74.456783 c -1.2692,-0.28027 -2.2253,-0.84879 -3.4001,-2.02167 -2.0235,-2.02012 -3.565,-5.08099 -4.6135,-9.16075 -2.4725,-9.61988 -1.1441,-21.70563 3.0798,-28.021598 0.6568,-0.98218 1.7532,-2.18518 2.4878,-2.72973 1.925,-1.42696 4.0681,-1.56874 6.0736,-0.4018 0.8348,0.48571 2.3657,2.02797 3.0812,3.10391 1.0102,1.51921 2.0517,3.82489 2.7046,5.98774 2.1488,7.117878 2.154,16.331968 0.013,23.377798 -0.6767,2.22703 -1.7051,4.50988 -2.7177,6.03267 -0.7161,1.07697 -2.2467,2.61855 -3.0812,3.10339 -1.1138,0.64709 -2.6256,0.95133 -3.6276,0.73004 z m 1.6872,-2.54117 c 0.2475,-0.24749 0.2915,-0.36203 0.2915,-0.75897 0,-0.40237 -0.043,-0.51042 -0.3081,-0.77554 -0.2651,-0.26512 -0.3731,-0.30804 -0.7755,-0.30804 -0.4024,0 -0.5104,0.0429 -0.7755,0.30804 -0.2641,0.26409 -0.3081,0.37392 -0.3081,0.76976 0,0.48435 0.2402,0.86719 0.6596,1.0514 0.3523,0.15474 0.905,0.0245 1.2161,-0.28665 z m 4.1486,-10.29918 c -0.1738,-0.53119 -1.0982,-3.31904 -2.0541,-6.19524 -1.6982,-5.10958 -1.7334,-5.23136 -1.535,-5.31319 0.8189,-0.33771 1.3114,-0.64952 1.804,-1.14209 1.8118,-1.81177 1.8118,-4.68787 0,-6.49963 -1.8118,-1.811768 -4.6879,-1.811768 -6.4997,0 -1.7899,1.78995 -1.8113,4.66441 -0.048,6.45416 0.5968,0.60573 1.14,0.94256 1.9081,1.18313 0.298,0.0933 0.5418,0.19413 0.5418,0.22399 0,0.0299 -0.9116,2.7884 -2.0258,6.1301 -1.1142,3.3417 -2.0259,6.08679 -2.0259,6.1002 0,0.0134 2.3064,0.0244 5.1254,0.0244 l 5.1254,0 -0.3162,-0.9658 z m -3.9602,-26.259828 c 0.2475,-0.24748 0.2915,-0.36202 0.2915,-0.75897 0,-0.40236 -0.043,-0.51041 -0.308,-0.77553 -0.2651,-0.26513 -0.3732,-0.30804 -0.7756,-0.30804 -0.4023,0 -0.5104,0.0429 -0.7755,0.30804 -0.2641,0.26408 -0.308,0.37392 -0.308,0.76975 0,0.48436 0.2401,0.86719 0.6595,1.0514 0.3523,0.15474 0.905,0.0245 1.2161,-0.28665 z"
         style="fill:#000000" />
    </g>
			<text
     x="57"
     y="120"
     id="text2394"
     xml:space="preserve"
		       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
		';

		 if($element->NameElement!=""){
		 	$texter.= '<tspan dy="20"   style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">'.$element->NameElement.'</tspan>';

		}
		$texter.='<tspan dy="20" x="57" style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">km '.number_format($element->StartStreckenkilometerElement,3);

		$texter.='</tspan></text>';


$texter.="</g></a>";
return $texter;
}
function DrawHandeinschaltungGegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=300;
	$x=$tick-88;
	$x=str_ireplace(",","." ,$x );

	$texter='
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">

			 <g
       id="g4003"
       transform="matrix(0.45073744,0,0,0.45073744,49.41425,69.309089)">
      <rect
         y="17.348106"
         x="68.553505"
         height="71.428574"
         width="105.71429"
         id="rect3229"
         style="color:#000000;fill:#ffffff;fill-opacity:1;fill-rule:nonzero;stroke:#000000;stroke-width:2;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none;stroke-dashoffset:0;marker:none;visibility:visible;display:inline;overflow:visible;enable-background:accumulate"
         transform="matrix(0.99998341,-0.00576004,0.00576004,0.99998341,0,0)" />
      <path
         id="path2566-0-5-6-1-6-3"
         d="m 144.31634,30.83901 c 1.2692,0.28027 2.2253,0.84879 3.4001,2.02167 2.0235,2.02012 3.565,5.08099 4.6135,9.16075 2.4725,9.61988 1.1441,21.70563 -3.0798,28.021599 -0.6568,0.98218 -1.7532,2.18518 -2.4878,2.72973 -1.925,1.42696 -4.0681,1.56874 -6.0736,0.4018 -0.8348,-0.48571 -2.3657,-2.02797 -3.0812,-3.10391 -1.0102,-1.51921 -2.0517,-3.82489 -2.7046,-5.98774 -2.1488,-7.117879 -2.154,-16.331969 -0.013,-23.377799 0.6767,-2.22703 1.7051,-4.50988 2.7177,-6.03267 0.7161,-1.07697 2.2467,-2.61855 3.0812,-3.10339 1.1138,-0.64709 2.6256,-0.95133 3.6276,-0.73004 z m -1.6872,2.54117 c -0.2475,0.24749 -0.2915,0.36203 -0.2915,0.75897 0,0.40237 0.043,0.51042 0.3081,0.77554 0.2651,0.26512 0.3731,0.30804 0.7755,0.30804 0.4024,0 0.5104,-0.0429 0.7755,-0.30804 0.2641,-0.26409 0.3081,-0.37392 0.3081,-0.76976 0,-0.48435 -0.2402,-0.86719 -0.6596,-1.0514 -0.3523,-0.15474 -0.905,-0.0245 -1.2161,0.28665 z m -4.1486,10.29918 c 0.1738,0.53119 1.0982,3.31904 2.0541,6.19524 1.6982,5.10958 1.7334,5.23136 1.535,5.31319 -0.8189,0.33771 -1.3114,0.64952 -1.804,1.14209 -1.8118,1.81177 -1.8118,4.68787 0,6.49963 1.8118,1.811769 4.6879,1.811769 6.4997,0 1.7899,-1.78995 1.8113,-4.66441 0.048,-6.45416 -0.5968,-0.60573 -1.14,-0.94256 -1.9081,-1.18313 -0.298,-0.0933 -0.5418,-0.19413 -0.5418,-0.22399 0,-0.0299 0.9116,-2.7884 2.0258,-6.1301 1.1142,-3.3417 2.0259,-6.08679 2.0259,-6.1002 0,-0.0134 -2.3064,-0.0244 -5.1254,-0.0244 l -5.1254,0 0.3162,0.9658 z m 3.9602,26.259829 c -0.2475,0.24748 -0.2915,0.36202 -0.2915,0.75897 0,0.40236 0.043,0.51041 0.308,0.77553 0.2651,0.26513 0.3732,0.30804 0.7756,0.30804 0.4023,0 0.5104,-0.0429 0.7755,-0.30804 0.2641,-0.26408 0.308,-0.37392 0.308,-0.76975 0,-0.48436 -0.2401,-0.86719 -0.6595,-1.0514 -0.3523,-0.15474 -0.905,-0.0245 -1.2161,0.28665 z"
         style="fill:#000000" />
      <path
         id="path2566-0-5-6-1-6-3-1"
         d="m 101.4592,30.267582 c 1.2692,0.28027 2.2253,0.84879 3.4001,2.02167 2.0235,2.02012 3.565,5.08099 4.6135,9.16075 2.4725,9.61988 1.1441,21.70563 -3.0798,28.021598 -0.6568,0.98218 -1.7532,2.18518 -2.4878,2.72973 -1.925,1.42696 -4.068099,1.56874 -6.073599,0.4018 -0.8348,-0.48571 -2.3657,-2.02797 -3.0812,-3.10391 -1.0102,-1.51921 -2.0517,-3.82489 -2.7046,-5.98774 -2.1488,-7.117878 -2.154,-16.331968 -0.013,-23.377798 0.6767,-2.22703 1.7051,-4.50988 2.7177,-6.03267 0.7161,-1.07697 2.2467,-2.61855 3.0812,-3.10339 1.1138,-0.64709 2.625599,-0.95133 3.627599,-0.73004 z m -1.687199,2.54117 c -0.2475,0.24749 -0.2915,0.36203 -0.2915,0.75897 0,0.40237 0.043,0.51042 0.3081,0.77554 0.265099,0.26512 0.373099,0.30804 0.775499,0.30804 0.4024,0 0.5104,-0.0429 0.7755,-0.30804 0.2641,-0.26409 0.3081,-0.37392 0.3081,-0.76976 0,-0.48435 -0.2402,-0.86719 -0.6596,-1.0514 -0.3523,-0.15474 -0.905,-0.0245 -1.216099,0.28665 z m -4.1486,10.29918 c 0.1738,0.53119 1.0982,3.31904 2.0541,6.19524 1.6982,5.10958 1.7334,5.23136 1.535,5.31319 -0.8189,0.33771 -1.3114,0.64952 -1.804,1.14209 -1.8118,1.81177 -1.8118,4.68787 0,6.49963 1.8118,1.811768 4.687899,1.811768 6.499699,0 1.7899,-1.78995 1.8113,-4.66441 0.048,-6.45416 -0.5968,-0.60573 -1.14,-0.94256 -1.9081,-1.18313 -0.298,-0.0933 -0.5418,-0.19413 -0.5418,-0.22399 0,-0.0299 0.9116,-2.7884 2.0258,-6.1301 1.1142,-3.3417 2.0259,-6.08679 2.0259,-6.1002 0,-0.0134 -2.3064,-0.0244 -5.1254,-0.0244 l -5.125399,0 0.3162,0.9658 z m 3.9602,26.259828 c -0.2475,0.24748 -0.2915,0.36202 -0.2915,0.75897 0,0.40236 0.043,0.51041 0.308,0.77553 0.2651,0.26513 0.3732,0.30804 0.775599,0.30804 0.4023,0 0.5104,-0.0429 0.7755,-0.30804 0.2641,-0.26408 0.308,-0.37392 0.308,-0.76975 0,-0.48436 -0.2401,-0.86719 -0.6595,-1.0514 -0.3523,-0.15474 -0.904999,-0.0245 -1.216099,0.28665 z"
         style="fill:#000000" />
    </g>
			<text
     x="57"
     y="20"
     id="text2394"
     xml:space="preserve"
		       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
		';
			$texter.='<tspan dy="20"  style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">km '.number_format($element->StartStreckenkilometerElement,3);

		 if($element->NameElement!=""){
		 	$texter.= '<tspan dy="20" x="75"  style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">'.$element->NameElement.'</tspan>';

		}
		$texter.='</tspan></text>';


$texter.="</g></a>";
return $texter;
}
function DrawKontaktGegenRichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=660;
	$x=$tick+12;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">
			 <g
			     transform="translate(-147.035846,-350.483456)"
			     id="g3335">
			    <rect
			       width="47.115238"
			       height="10.373513"
			       x="97.97271"
			       y="74.604141"
			       id="rect2545"
			       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:1.38953912;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 162.98254,64.246323 L 160.15625,67.072609 L 157.32996,64.246323 L 160.15625,61.420036 L 162.98254,64.246323 z"
			       transform="matrix(2.2748142,0,0,2.1161127,-248.56377,-56.516799)"
			       id="path3319"
			       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:0;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 162.98254,64.246323 L 160.15625,67.072609 L 157.32996,64.246323 L 160.15625,61.420036 L 162.98254,64.246323 z"
			       transform="matrix(2.2748142,0,0,2.1161127,-236.42315,-55.775071)"
			       id="path3329"
			       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:0;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 162.98254,64.246323 L 160.15625,67.072609 L 157.32996,64.246323 L 160.15625,61.420036 L 162.98254,64.246323 z"
			       transform="matrix(2.2748142,0,0,2.1161127,-260.99301,-56.122497)"
			       id="path3331"
			       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:0;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 162.98254,64.246323 L 160.15625,67.072609 L 157.32996,64.246323 L 160.15625,61.420036 L 162.98254,64.246323 z"
			       transform="matrix(2.2748142,0,0,2.1161127,-223.82848,-55.674887)"
			       id="path3333"
			       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:0;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			  </g>

		  <text
       x="0.4560509"
       y="40.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-10.4560509"
         y="-8"
         id="tspan4490">'.utf8_decode($element->__toString()).' km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>


 <path
       d="m 937.06628,684.28042 -9.73049,-16.85371 19.46099,0 z"
       transform="translate(-930,-685)"
       id="path3472"
       style="fill:#000000;fill-opacity:1;stroke:none" />
		</g></a>

	';
}
function DrawKontaktRichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=660;
	$x=$tick+12;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">
			 <g
			     transform="translate(-100.035846,200.483456)"
			     id="g3335">
			    <rect
			       width="47.115238"
			       height="10.373513"
			       x="97.97271"
			       y="74.604141"
			       id="rect2545"
			       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:1.38953912;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 162.98254,64.246323 L 160.15625,67.072609 L 157.32996,64.246323 L 160.15625,61.420036 L 162.98254,64.246323 z"
			       transform="matrix(2.2748142,0,0,2.1161127,-248.56377,-56.516799)"
			       id="path3319"
			       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:0;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 162.98254,64.246323 L 160.15625,67.072609 L 157.32996,64.246323 L 160.15625,61.420036 L 162.98254,64.246323 z"
			       transform="matrix(2.2748142,0,0,2.1161127,-236.42315,-55.775071)"
			       id="path3329"
			       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:0;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 162.98254,64.246323 L 160.15625,67.072609 L 157.32996,64.246323 L 160.15625,61.420036 L 162.98254,64.246323 z"
			       transform="matrix(2.2748142,0,0,2.1161127,-260.99301,-56.122497)"
			       id="path3331"
			       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:0;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 162.98254,64.246323 L 160.15625,67.072609 L 157.32996,64.246323 L 160.15625,61.420036 L 162.98254,64.246323 z"
			       transform="matrix(2.2748142,0,0,2.1161127,-223.82848,-55.674887)"
			       id="path3333"
			       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:0;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			  </g>

		   <text
       x="0"
       y="46.49485"
       id="text4488"
       transform="rotate(90 0,46.49485)"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="10.4093429"
         y="65.49485"
         id="tspan4490">'.utf8_decode($element->__toString()).' km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>

<path
     d="m 937.06628,684.28042 -9.73049,-16.85371 19.46099,0 z"
     transform="matrix(-1,0,0,-1,930,685)"
     id="path3472"
     style="fill:#000000;fill-opacity:1;stroke:none" />

		</g></a>';
}
function DrawUESGegenrichtung($element){

	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=400;
	$x=$tick+12;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">
				<g
			     transform="translate(-376.83824,-496.48438)"
			     id="g2476">
			    <rect
			       width="36.74173"
			       height="19.784008"
			       x="338.21231"
		       y="475.94211"
		       id="rect2470"
		       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
		    <path
		       d="M 356.11213,486.30515 A 6.5946693,6.5946693 0 1 1 342.92279,486.30515 A 6.5946693,6.5946693 0 1 1 356.11213,486.30515 z"
		       transform="translate(-2,-0.9420956)"
		       id="path2472"
		       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
		    <path
		       d="M 356.11213,486.30515 A 6.5946693,6.5946693 0 1 1 342.92279,486.30515 A 6.5946693,6.5946693 0 1 1 356.11213,486.30515 z"
		       transform="translate(15.38328,-0.9420949)"
		       id="path2474"
		       style="fill:#ffff00;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
		  </g>
		 <text
       x="0.4560509"
       y="40.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-10.4560509"
         y="-20"
         id="tspan4490">'.utf8_decode($element->__toString()).' km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>

		</g></a>

	';
}
function DrawUESRichtung($element){

		$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=950;
	$x=$tick+48;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">
				<g
			     transform="translate(-376.83824,-496.48438)"
			     id="g2476"><rect
				       width="36.74173"
				       height="19.784008"
				      x="338.21231"
		       y="475.94211"
			       id="rect2470"
			       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 356.11213,486.30515 A 6.5946693,6.5946693 0 1 1 342.92279,486.30515 A 6.5946693,6.5946693 0 1 1 356.11213,486.30515 z"
			       transform="translate(-2,-0.9420956)"
			       id="path2472"
			       style="fill:#ffff00;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 356.11213,486.30515 A 6.5946693,6.5946693 0 1 1 342.92279,486.30515 A 6.5946693,6.5946693 0 1 1 356.11213,486.30515 z"
			       transform="translate(15.38328,-0.9420949)"
			       id="path2474"
			       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			</g>
		  <text
       x="0"
       y="46.49485"
       id="text4488"
       transform="rotate(90 0,46.49485)"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-40.4093429"
         y="85.49485"
         id="tspan4490">'.utf8_decode($element->__toString()).' km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>

		</g></a>

	';
}
function DrawUESWhGegenrichtung($element){

	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=400;
	$x=$tick+12;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">
				<g
			     transform="translate(-376.83824,-496.48438)"
			     id="g2476">
			    <rect
			       width="36.74173"
			       height="19.784008"
			       x="338.21231"
		       y="475.94211"
		       id="rect2470"
		       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
		    <path
		       d="M 356.11213,486.30515 A 6.5946693,6.5946693 0 1 1 342.92279,486.30515 A 6.5946693,6.5946693 0 1 1 356.11213,486.30515 z"
		       transform="translate(-2,-0.9420956)"
		       id="path2472"
		       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
		    <path
		       d="M 356.11213,486.30515 A 6.5946693,6.5946693 0 1 1 342.92279,486.30515 A 6.5946693,6.5946693 0 1 1 356.11213,486.30515 z"
		       transform="translate(15.38328,-0.9420949)"
		       id="path2474"
		       style="fill:#ffff00;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
		  </g>
		 <text
       x="0.4560509"
       y="40.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-10.4560509"
         y="-20"
         id="tspan4490">'.utf8_decode($element->__toString()).' km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
       d="m 407.57416,938.69171 a 5.9586864,5.9586864 0 1 1 -11.91737,0 5.9586864,5.9586864 0 1 1 11.91737,0 z"
       transform="translate(-395,-950)"
       id="path3903"
       style="fill:none;stroke:#000000;stroke-width:2;" />

		</g></a>

	';
}
function DrawUESWhRichtung($element){

		$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=950;
	$x=$tick+48;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">
				<g
			     transform="translate(-376.83824,-496.48438)"
			     id="g2476"><rect
				       width="36.74173"
				       height="19.784008"
				      x="338.21231"
		       y="475.94211"
			       id="rect2470"
			       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 356.11213,486.30515 A 6.5946693,6.5946693 0 1 1 342.92279,486.30515 A 6.5946693,6.5946693 0 1 1 356.11213,486.30515 z"
			       transform="translate(-2,-0.9420956)"
			       id="path2472"
			       style="fill:#ffff00;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			    <path
			       d="M 356.11213,486.30515 A 6.5946693,6.5946693 0 1 1 342.92279,486.30515 A 6.5946693,6.5946693 0 1 1 356.11213,486.30515 z"
			       transform="translate(15.38328,-0.9420949)"
			       id="path2474"
			       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
			</g>
		  <text
       x="0"
       y="46.49485"
       id="text4488"
       transform="rotate(90 0,46.49485)"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-40.4093429"
         y="85.49485"
         id="tspan4490">'.utf8_decode($element->__toString()).' km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
 <path
       d="m 407.57416,938.69171 a 5.9586864,5.9586864 0 1 1 -11.91737,0 5.9586864,5.9586864 0 1 1 11.91737,0 z"
       transform="translate(-447,-950)"
       id="path3903"
       style="fill:none;stroke:#000000;stroke-width:2;" />

		</g></a>

	';
}
function DrawBufferstopRichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=650;
	$x=$tick+8;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">


		    <line
		       x1="0"
		       y1="-22"
		       x2="0"
		       y2="37"
		       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:5;stroke-opacity:1"
		       id="line54" />
		    <line
		       x1="-25"
		       y1="-20"
		       x2="0"
		       y2="-20"
		       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:3.63048863;stroke-opacity:1"
		       id="line56" />
		    <line
		       x1="-25"
		       y1="35"
		       x2="0"
		       y2="35"
		       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:3.63048863;stroke-opacity:1"
		       id="line2548" />
		  <text
		       x="-3.6437774"
		       y="56.994862"
		       id="text3179"
		       xml:space="preserve"
		       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
		         x="0"
		         y="53.994862"
		         id="tspan3181"
		         style="font-size:16px">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
		  </g></a>
	';
}
function DrawBufferstopGegenrichtung($element){
$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=650;
	$x=$tick+8;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">

					 <g
		     id="layer1">
		    <line
		       x1="0"
		       y1="-22"
		       x2="0"
		       y2="37"
		       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:5;stroke-opacity:1"
		       id="line54" />
		    <line
		       x1="25"
		       y1="-20"
		       x2="0"
		       y2="-20"
		       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:3.63048863;stroke-opacity:1"
		       id="line56" />
		    <line
		       x1="25"
		       y1="35"
		       x2="0"
		       y2="35"
		       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:3.63048863;stroke-opacity:1"
		       id="line2548" />
		  </g></g></a>
	';
}
function DrawNe1Richtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=710;
	$x=$tick+8;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">
		    <path
		       d="M 1.6317381,-15.588959 L 22.551886,-12.860244 L 22.551886,11.971061 L 1.6317381,14.517862 L 1.6317381,-15.588959 z"
		       id="rect3176"
		       style="fill:none;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-opacity:1" />
		    <text
		       x="-3.6437774"
		       y="56.994862"
		       transform="rotate(90 -3.6437774,56.994862)"
		       id="text3179"
		       xml:space="preserve"
		       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
		         x="0"
		         y="53.994862"
		         id="tspan3181"
		         style="font-size:16px">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
		  <path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,30.49485"
     id="path2903"
     />
		  </g></a>
		';


}
function DrawNe1Gegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=600;
	$x=$tick-12;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">
		    <path
		     d="M 22.551886,-15.588959 L 1.6317381,-12.860244 L 1.6317381,11.971061 L 22.551886,14.517862 L 22.551886,-15.588959 z"
		     id="rect3176"
		     style="fill:none;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-opacity:1" />
		  <text
       x="0.4560509"
       y="50.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="0.4560509"
         y="20.8654723"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 25,-150 L 25,0"
     id="path2903"
     />
	 </g></a>
		';


}
function DrawNe2Richtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=710;
	$x=$tick+8;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">
		    <text
       x="38.637405"
       y="0.58368"
transform="rotate(90 38.637405,109.58368)"
       id="text3179"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
	   <tspan
         x="-10.36259356"
         y="165.583679"

         id="tspan3181"
         style="font-size:16px">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
    <rect
       width="40.029182"
       height="22.594664"
       x="0.75593567"
       y="17.404408"
       id="rect2493"
       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:2.09872794;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <path
       d="M 55.82822,17.612589 L 37.443773,28.226854 L 37.443773,6.9983234 L 55.82822,17.612589 z"
       transform="matrix(1.0560155,0,0,0.9975175,-38.81281,11.113346)"
       id="path2503"
       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <path
       d="M 55.82822,17.612589 L 37.443773,28.226854 L 37.443773,6.9983234 L 55.82822,17.612589 z"
       transform="matrix(-1.0156115,0,0,-0.9993007,78.891091,46.282483)"
       id="path2505"
       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
       <path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,30.49485"
     id="path2903"
     />
  </g></a>
		';


}
function DrawNe2Gegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	//$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=600;
	$x=$tick-12;
	$x=str_ireplace(",","." ,$x );

	return '
		<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$x.','.$y.')"
		     id="layer1">
		    <text
       x="0.4560509"
       y="50.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-10.4560509"
         y="0.8654723"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<rect
       width="40.029182"
       height="22.594664"
       x="-40.8792"
       y="-23.231485"
       id="rect2493"
       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:2.09872794;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <path
       d="M 55.82822,17.612589 L 37.443773,28.226854 L 37.443773,6.9983234 L 55.82822,17.612589 z"
       transform="matrix(1.0560155,0,0,0.9975175,-80.447946,-29.522547)"
       id="path2503"
       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <path
       d="M 55.82822,17.612589 L 37.443773,28.226854 L 37.443773,6.9983234 L 55.82822,17.612589 z"
       transform="matrix(-1.0156115,0,0,-0.9993007,37.255955,5.64659)"
       id="path2505"
       style="fill:#ffffff;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
  <path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,-150 L 0,0"
     id="path2903"
     />
	 </g></a>
		';


}
function DrawLf7BUGegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=575;
	$x=$tick-39;
	$x=str_ireplace(",","." ,$x );

	return '
<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >

   <g
     transform="translate('.$x.','.$y.')"
     id="g4533">
    <flowRoot
       transform="matrix(0,0.1084647,-0.1084647,0,197.74643,-2104.8057)"
       id="flowRoot2391"
       xml:space="preserve"
       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
         id="flowRegion2393" /><flowPara
         id="flowPara2397"
         style="font-size:200px" /></flowRoot>    <rect
       width="34.464287"
       height="20"
       x="-35.178574"
       y="-20.755037"
       transform="scale(-1,-1)"
       id="rect2952"
       style="fill:white;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <text
       x="-17.96472"
       y="26.001637"
       transform="matrix(0,-1,1,0,0,0)"
       id="text2837"
       xml:space="preserve"
       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-17.96472"
         y="26.001637"
         id="tspan2839"><tspan
           x="-17.96472"
           y="26.001637"
           id="tspan2841"
           style="font-size:21.30329895px">'.$speed.'</tspan></tspan></text>
    <rect
       width="14.152607"
       height="20.491892"
       x="-49.085232"
       y="-21.000982"
       transform="scale(-1,-1)"
       id="rect3795"
       style="fill:none;stroke:#000000;stroke-width:0.90810829;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <text
       x="-20.079618"
       y="48.093979"
       transform="matrix(0,-1,1,0,0,0)"
       id="text3797"
       xml:space="preserve"
       style="font-size:13px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-20.079618"
         y="48.093979"
         id="tspan3799">BU<tspan
   x="-20.079618"
   y="48.093979"
   id="tspan3801"
   style="font-size:13px" /></tspan></text>
    <text
       x="0.4560509"
       y="50.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-30.4560509"
         y="50.8654723"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 50,-150 L 50,0"
     id="path2903"
     />
	 </g></a>
';

}
function DrawLf7BURichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=700;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );
	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" ><g transform="translate('.$tick.','.$y.')">
		<flowRoot
       transform="matrix(0,0.1084647,-0.1084647,0,148.41947,-2126.1472)"
       id="flowRoot2391"
       xml:space="preserve"
       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
         id="flowRegion2393" /><flowPara
         id="flowPara2397"
         style="font-size:200px" /></flowRoot>    <rect
       width="34.464287"
       height="20"
       x="14.375"
       y="0.7047019"
       id="rect2952"
       style="fill:none;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <text
       x="3.4950199"
       y="-23.551935"
       transform="matrix(0,1,-1,0,0,0)"
       id="text2837"
       xml:space="preserve"
       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="3.4950199"
         y="-23.551935"
         id="tspan2839"><tspan
           x="3.4950199"
           y="-23.551935"
           id="tspan2841"
           style="font-size:21.30329895px">'.$speed.'</tspan></tspan></text>
    <rect
       width="14.152607"
       height="20.491892"
       x="0.46834058"
       y="0.45875689"
       id="rect3795"
       style="fill:none;stroke:#000000;stroke-width:0.90810829;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <text
       x="1.3801208"
       y="-1.4595945"
       transform="matrix(0,1,-1,0,0,0)"
       id="text3797"
       xml:space="preserve"
       style="font-size:13px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="1.3801208"
         y="-1.4595945"
         id="tspan3799">BU<tspan
   x="1.3801208"
   y="-1.4595945"
   id="tspan3801"
   style="font-size:13px" /></tspan></text>
    <text
       x="0"
       y="46.49485"
       transform="rotate(90 0,46.49485)"
       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-1.4093429"
         y="65.49485"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,30.49485"
     id="path2903"
     />
	  </g></a>

	';

}
function DrawLf7Richtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=700;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
		<flowRoot
	       transform="matrix(0,-0.1084647,0.1084647,0,-147.03215,2126.3158)"
	       id="flowRoot2391"
	       xml:space="preserve"
	       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
	         id="flowRegion2393" /><flowPara
	         id="flowPara2397"
	         style="font-size:200px" /></flowRoot>    <rect
	       width="34.464287"
	       height="20"
	       x="0.71428573"
	       y="0.75503689"
	       id="rect2952"
	       style="fill:white;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
	    <text
	       x="3.5453534"
	       y="-9.891222"
	       transform="matrix(0,1,-1,0,0,0)"
	       id="text2837"
	       xml:space="preserve"
	       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
	         x="3.5453534"
	         y="-9.891222"
	         id="tspan2839"><tspan
	           x="3.5453534"
	           y="-9.891222"
	           id="tspan2841"
	           style="font-size:21.30329895px">'.$speed.'</tspan></tspan></text>
	        <text
       x="0"
       y="46.49485"
       transform="rotate(90 0,46.49485)"
       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-1.4093429"
         y="65.49485"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,30.49485"
     id="path2903"
     />
	  </g></a>

	';
}

function DrawLf7Gegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=575;
	$tick=$tick-25;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
		<flowRoot
	       transform="matrix(0,-0.1084647,0.1084647,0,-147.03215,2126.3158)"
	       id="flowRoot2391"
	       xml:space="preserve"
	       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
	         id="flowRegion2393" /><flowPara
	         id="flowPara2397"
	         style="font-size:200px" /></flowRoot>    <rect
	       width="34.464287"
	       height="20"
	       x="0.71428573"
	       y="0.75503689"
	       id="rect2952"
	       style="fill:white;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
	    <text
	       x="-17.015945"
	       y="25.400606"
	       transform="matrix(0,-1,1,0,0,0)"
	       id="text2837"
	       xml:space="preserve"
	       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
	         x="-17.015945"
	         y="25.400606"
	         id="tspan2839"><tspan
	           x="-17.015945"
	           y="25.400606"
	           id="tspan2841"
	           style="font-size:21.30329895px">'.$speed.'</tspan></tspan></text>
	        <text
       x="0.4560509"
       y="40.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-30.4560509"
         y="40.8654723"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 35,-150 L 35,0"
     id="path2903"
     />
	  </g></a>

	';
}
function DrawLf6Gegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.',575)"
     id="layer1">
    <path
       d="M 421.39817,537.21092 L 18.601825,537.21091 L 220,188.37904 L 421.39817,537.21092 z"
       transform="matrix(0,0.1084647,-0.1084647,0,20.395114,-1.9772816)"
       id="path2387" />
    <path
       d="M 342.61483,732.40423 L 5.9565763,732.40423 L 174.28571,440.84962 L 342.61483,732.40423 z"
       transform="matrix(0,0.1084647,-0.1084647,0,43.906244,3.312637)"
       id="path2389"
       style="fill:#ff6600" />
    <flowRoot
       transform="matrix(0,-0.1084647,0.1084647,0,-147.03215,2126.3158)"
       id="flowRoot2391"
       xml:space="preserve"
       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
         id="flowRegion2393" /><flowPara
         id="flowPara2397"
         style="font-size:200px" /></flowRoot>    <text
       x="-28.087374"
       y="-15.135107"
       transform="matrix(0,-1,1,0,0,0)"
       id="text2837"
       xml:space="preserve"
       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-28.087374"
         y="-15.135107"
         id="tspan2839"><tspan
           x="-28.087374"
           y="-15.135107"
           id="tspan2841"
           style="font-size:21.30329895px">'.$speed.'</tspan></tspan></text>
             <text
       x="-8.4560509"
       y="-0.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-48.4560509"
         y="-0.8654723"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,-150 L 0,0"
     id="path2903"
     />
  </g></a>
';
}
function DrawLf6Richtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.',700)"
     id="layer1">
    <path
       d="M 421.39817,537.21092 L 18.601825,537.21091 L 220,188.37904 L 421.39817,537.21092 z"
       transform="matrix(0,-0.1084647,0.1084647,0,-20.448641,45.747186)"
       id="path2387" />
    <path
       d="M 342.61483,732.40423 L 5.9565763,732.40423 L 174.28571,440.84962 L 342.61483,732.40423 z"
       transform="matrix(0,-0.1084647,0.1084647,0,-43.796811,40.584616)"
       id="path2389"
       style="fill:#ff6600" />
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,30.49485"
     id="path2903"
     />

    <flowRoot
       transform="matrix(0,0.1084647,-0.1084647,0,109.17501,-21.591404)"
       id="flowRoot2391"
       xml:space="preserve"
       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
         id="flowRegion2393" /><flowPara
         id="flowPara2397"
         style="font-size:200px" /></flowRoot>    <text
       x="14.616782"
       y="-17.123367"
       transform="matrix(0,1,-1,0,0,0)"
       id="text2837"
       xml:space="preserve"
       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="14.616782"
         y="-17.123367"
         id="tspan2839"><tspan
           x="14.616782"
           y="-17.123367"
           id="tspan2841"
           style="font-size:21.30329895px">'.$speed.'</tspan></tspan></text>
    <text
       x="0"
       y="46.49485"
       id="text4488"
       transform="rotate(90 0,46.49485)"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-1.4093429"
         y="65.49485"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>


	</g></a>


';


}
function DrawHRichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=700;
	$tick=$tick+15;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
		<flowRoot
	       transform="matrix(0,-0.1084647,0.1084647,0,-147.03215,2126.3158)"
	       id="flowRoot2391"
	       xml:space="preserve"
	       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
	         id="flowRegion2393" /><flowPara
	         id="flowPara2397"
	         style="font-size:200px" /></flowRoot>    <rect
	       width="34.464287"
	       height="20"
	       x="0.71428573"
	       y="0.75503689"
	       id="rect2952"
	       style="fill:white;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
	    <text
	       x="3.5453534"
	       y="-9.891222"
	       transform="matrix(0,1,-1,0,0,0)"
	       id="text2837"
	       xml:space="preserve"
	       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
	         x="3.5453534"
	         y="-9.891222"
	         id="tspan2839"><tspan
	           x="3.5453534"
	           y="-9.891222"
	           id="tspan2841"
	           style="font-size:21.30329895px">H</tspan></tspan></text>
	        <text
       x="0"
       y="46.49485"
       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-1.4093429"
         y="65.49485"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>

	  </g></a>

	';
}

function DrawHGegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=575;
	$tick=$tick-20;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
		<flowRoot
	       transform="matrix(0,-0.1084647,0.1084647,0,-147.03215,2126.3158)"
	       id="flowRoot2391"
	       xml:space="preserve"
	       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
	         id="flowRegion2393" /><flowPara
	         id="flowPara2397"
	         style="font-size:200px" /></flowRoot>    <rect
	       width="34.464287"
	       height="20"
	       x="0.71428573"
	       y="0.75503689"
	       id="rect2952"
	       style="fill:white;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
	    <text
	       x="-17.015945"
	       y="25.400606"
	       transform="matrix(0,-1,1,0,0,0)"
	       id="text2837"
	       xml:space="preserve"
	       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
	         x="-17.015945"
	         y="25.400606"
	         id="tspan2839"><tspan
	           x="-17.015945"
	           y="25.400606"
	           id="tspan2841"
	           style="font-size:21.30329895px">H</tspan></tspan></text>
	        <text
       x="0.4560509"
       y="50.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-30.4560509"
         y="50.8654723"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 35,-150 L 35,0"
     id="path2903"
     />
	  </g></a>

	';
}
function DrawPRichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=800;
	$tick=$tick+15;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
		<flowRoot
	       transform="matrix(0,-0.1084647,0.1084647,0,-147.03215,2126.3158)"
	       id="flowRoot2391"
	       xml:space="preserve"
	       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
	         id="flowRegion2393" /><flowPara
	         id="flowPara2397"
	         style="font-size:200px" /></flowRoot>    <rect
	       width="34.464287"
	       height="20"
	       x="0.71428573"
	       y="0.75503689"
	       id="rect2952"
	       style="fill:white;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
	    <text
	       x="3.5453534"
	       y="-9.891222"
	       transform="matrix(0,1,-1,0,0,0)"
	       id="text2837"
	       xml:space="preserve"
	       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
	         x="3.5453534"
	         y="-9.891222"
	         id="tspan2839"><tspan
	           x="3.5453534"
	           y="-9.891222"
	           id="tspan2841"
	           style="font-size:21.30329895px">P</tspan></tspan></text>
	        <text
       x="0"
       y="46.49485"
       transform="rotate(90 0,46.49485)"
       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-1.4093429"
         y="65.49485"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,30.49485"
     id="path2903"
     />
	  </g></a>

	';
}

function DrawPGegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=475;
	$tick=$tick-20;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
		<flowRoot
	       transform="matrix(0,-0.1084647,0.1084647,0,-147.03215,2126.3158)"
	       id="flowRoot2391"
	       xml:space="preserve"
	       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
	         id="flowRegion2393" /><flowPara
	         id="flowPara2397"
	         style="font-size:200px" /></flowRoot>    <rect
	       width="34.464287"
	       height="20"
	       x="0.71428573"
	       y="0.75503689"
	       id="rect2952"
	       style="fill:white;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
	    <text
	       x="-17.015945"
	       y="25.400606"
	       transform="matrix(0,-1,1,0,0,0)"
	       id="text2837"
	       xml:space="preserve"
	       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
	         x="-17.015945"
	         y="25.400606"
	         id="tspan2839"><tspan
	           x="-17.015945"
	           y="25.400606"
	           id="tspan2841"
	           style="font-size:21.30329895px">P</tspan></tspan></text>
	        <text
       x="0.4560509"
       y="30.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-30.4560509"
         y="30.8654723"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 35,-150 L 35,0"
     id="path2903"
     />
	  </g></a>

	';
}
function DrawPDoppelpunktGegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=475;
	$x=$tick-39;
	$x=str_ireplace(",","." ,$x );


	return '
<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >

   <g
     transform="translate('.$x.','.$y.')"
     id="g4533">
    <flowRoot
       transform="matrix(0,0.1084647,-0.1084647,0,197.74643,-2104.8057)"
       id="flowRoot2391"
       xml:space="preserve"
       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
         id="flowRegion2393" /><flowPara
         id="flowPara2397"
         style="font-size:200px" /></flowRoot>    <rect
       width="34.464287"
       height="20"
       x="-35.178574"
       y="-20.755037"
       transform="scale(-1,-1)"
       id="rect2952"
       style="fill:white;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <text
       x="-17.96472"
       y="26.001637"
       transform="matrix(0,-1,1,0,0,0)"
       id="text2837"
       xml:space="preserve"
       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-17.96472"
         y="26.001637"
         id="tspan2839"><tspan
           x="-17.96472"
           y="26.001637"
           id="tspan2841"
           style="font-size:21.30329895px">P</tspan></tspan></text>
    <rect
       width="14.152607"
       height="20.491892"
       x="-49.085232"
       y="-21.000982"
       transform="scale(-1,-1)"
       id="rect3795"
       style="fill:none;stroke:#000000;stroke-width:0.90810829;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <text
       x="-20.079618"
       y="48.093979"
       transform="matrix(0,-1,1,0,0,0)"
       id="text3797"
       xml:space="preserve"
       style="font-size:13px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-19.079618"
         y="46.093979"
         id="tspan3799">&#9679;&#9679;<tspan
   x="-20.079618"
   y="48.093979"
   id="tspan3801"
   style="font-size:13px" /></tspan></text>
    <text
       x="0.4560509"
       y="50.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-30.4560509"
         y="50.8654723"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 50,-150 L 50,0"
     id="path2903"
     />
	 </g></a>
';

}
function DrawPDoppelpunktRichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=800;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
		<flowRoot
       transform="matrix(0,0.1084647,-0.1084647,0,148.41947,-2126.1472)"
       id="flowRoot2391"
       xml:space="preserve"
       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
         id="flowRegion2393" /><flowPara
         id="flowPara2397"
         style="font-size:200px" /></flowRoot>    <rect
       width="34.464287"
       height="20"
       x="14.375"
       y="0.7047019"
       id="rect2952"
       style="fill:none;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <text
       x="3.4950199"
       y="-23.551935"
       transform="matrix(0,1,-1,0,0,0)"
       id="text2837"
       xml:space="preserve"
       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="3.4950199"
         y="-23.551935"
         id="tspan2839"><tspan
           x="3.4950199"
           y="-23.551935"
           id="tspan2841"
           style="font-size:21.30329895px">P</tspan></tspan></text>
    <rect
       width="14.152607"
       height="20.491892"
       x="0.46834058"
       y="0.45875689"
       id="rect3795"
       style="fill:none;stroke:#000000;stroke-width:0.90810829;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
<text
       x="1.3801208"
       y="-1.4595945"
       transform="matrix(0,1,-1,0,0,0)"
       id="text3797"
       xml:space="preserve"
       style="font-size:13px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="2.5801208"
         y="-3.8"
         id="tspan3799">&#9679;&#9679;<tspan
   x="1.3801208"
   y="-1.4595945"
   id="tspan3801"
   style="font-size:13px" /></tspan></text>



    <text
       x="0"
       y="46.49485"
       transform="rotate(90 0,46.49485)"
       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-1.4093429"
         y="65.49485"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,30.49485"
     id="path2903"
     />
	  </g></a>

	';

}
function DrawPHpGegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=475;
	$x=$tick-39;
	$x=str_ireplace(",","." ,$x );


	return '
<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >

   <g
     transform="translate('.$x.','.$y.')"
     id="g4533">
    <flowRoot
       transform="matrix(0,0.1084647,-0.1084647,0,197.74643,-2104.8057)"
       id="flowRoot2391"
       xml:space="preserve"
       style="font-size:40px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><flowRegion
         id="flowRegion2393" /><flowPara
         id="flowPara2397"
         style="font-size:200px" /></flowRoot>    <rect
       width="34.464287"
       height="20"
       x="-35.178574"
       y="-20.755037"
       transform="scale(-1,-1)"
       id="rect2952"
       style="fill:white;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <text
       x="-17.96472"
       y="26.001637"
       transform="matrix(0,-1,1,0,0,0)"
       id="text2837"
       xml:space="preserve"
       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-17.96472"
         y="26.001637"
         id="tspan2839"><tspan
           x="-17.96472"
           y="26.001637"
           id="tspan2841"
           style="font-size:21.30329895px">P</tspan></tspan></text>

    <text
       x="-8.4560509"
       y="-27.8654723"
       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-8.4560509"
         y="-27.8654723"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
     <rect
     width="10.434156"
     height="20.61787"
     x="-45.025391"
     y="0.15242949"
     id="rect3013"
     style="fill:#ffffff;stroke:#000000;stroke-width:0.78213;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1"
     transform="scale(-1,1)" />
  <path
     style="fill:none;fill-rule:evenodd;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
     d="M 45.137607,4.4659056 C 34.479012,4.4659056 34.479012,4.4659056 34.479012,4.4659056"
     id="path3015" />
  <path
     style="fill:none;fill-rule:evenodd;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
     d="M 44.804525,15.790663 C 34.145931,15.790663 34.145931,15.790663 34.145931,15.790663"
     id="path3017" />

  </g></a>
';

}
function DrawPHpRichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=800;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
	<rect
       width="34.464287"
       height="20"
       x="10.140239"
       y="0.83600909"
       id="rect2863"
       style="fill:#ffffff;stroke:#000000;stroke-width:1.39999998;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <text
       x="3.6263256"
       y="-19.317175"
       transform="matrix(0,1,-1,0,0,0)"
       id="text2865"
       xml:space="preserve"
       style="font-size:30.43328476px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="3.6263256"
         y="-19.317175"
         id="tspan2867"><tspan
           x="3.6263256"
           y="-19.317175"
           id="tspan2869"
           style="font-size:21.30329895px">P</tspan></tspan></text>
    <text
       x="-0.56647998"
       y="45.90966"
       id="text2871"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-1.9758229"
         y="64.90966"
         id="tspan2873">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
    <rect
       width="10.434156"
       height="20.61787"
       x="0.44529814"
       y="0.48551071"
       id="rect3013"
       style="fill:#ffffff;stroke:#000000;stroke-width:0.78213;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1" />
    <path
       d="M 0.33308108,4.7989865 C 10.991676,4.7989865 10.991676,4.7989865 10.991676,4.7989865"
       id="path3015"
       style="fill:none;fill-rule:evenodd;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1" />
    <path
       d="M 0.66616218,16.123744 C 11.324757,16.123744 11.324757,16.123744 11.324757,16.123744"
       id="path3017"
       style="fill:none;fill-rule:evenodd;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1" />


	  </g></a>

	';

}
function DrawSchienenkontaktRichtung($element){
    $endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=800;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
     <text
       x="0"
       y="46.49485"
       id="text4488"
       transform="rotate(90 0,46.49485)"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-130.4093429"
         y="65.49485"
         id="tspan4490">'.utf8_decode($element->__toString()).' km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     d="m 937.06628,684.28042 -9.73049,-16.85371 19.46099,0 z"
     transform="matrix(-1,0,0,-1,920,545)"
     id="path3472"
     style="fill:#000000;fill-opacity:1;stroke:none" />


       </g></a>';
    
}
function DrawSchienenkontaktGegenrichtung($element){
    $endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=800;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
    <text
       x="0.4560509"
       y="40.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="130.4560509"
         y="-8"
         id="tspan4490">'.utf8_decode($element->__toString()).' km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>


 <path
       d="m 937.06628,684.28042 -9.73049,-16.85371 19.46099,0 z"
       transform="translate(-930,-825)"
       id="path3472"
       style="fill:#000000;fill-opacity:1;stroke:none" />

       </g></a>';
    
}
function DrawRautentafelRichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=800;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
    <rect
       style="fill:#ffffff;stroke:#000000;stroke-width:1.90708423;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1"
       id="rect2863"
       transform="scale(-1,1)"
       y="0.75646979"
       x="-66.735161"
       height="19.492916"
       width="65.615456" />
    <path
       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1"
       id="path3188"
       transform="matrix(0.8831975,0,0,0.8831975,-26.192415,-27.41903)"
       d="M 48.988969,43.520214 L 41.923252,50.585931 L 34.857535,43.520214 L 41.923252,36.454497 L 48.988969,43.520214 z" />
    <path
       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1"
       id="path3192"
       transform="matrix(0.8831975,0,0,0.8831975,-10.176787,-27.419028)"
       d="M 48.988969,43.520214 L 41.923252,50.585931 L 34.857535,43.520214 L 41.923252,36.454497 L 48.988969,43.520214 z" />
    <path
       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1"
       id="path3194"
       transform="matrix(0.8831975,0,0,0.8831975,5.3677899,-27.419028)"
       d="M 48.988969,43.520214 L 41.923252,50.585931 L 34.857535,43.520214 L 41.923252,36.454497 L 48.988969,43.520214 z" />
    <path
       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1"
       id="path3196"
       transform="matrix(0.8831975,0,0,0.8831975,20.912367,-27.419028)"
       d="M 48.988969,43.520214 L 41.923252,50.585931 L 34.857535,43.520214 L 41.923252,36.454497 L 48.988969,43.520214 z" />
	 <text
       x="-0.56647998"
       y="45.90966"
       id="text2871"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-1.9758229"
         y="64.90966"
         id="tspan2873">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>



       </g></a>';

}
function DrawRautentafelGegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=475;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
    <rect
       style="fill:#ffffff;stroke:#000000;stroke-width:1.90708423;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1"
       id="rect2863"
       transform="scale(-1,1)"
       y="0.75646979"
       x="-66.735161"
       height="19.492916"
       width="65.615456" />
    <path
       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1"
       id="path3188"
       transform="matrix(0.8831975,0,0,0.8831975,-26.192415,-27.41903)"
       d="M 48.988969,43.520214 L 41.923252,50.585931 L 34.857535,43.520214 L 41.923252,36.454497 L 48.988969,43.520214 z" />
    <path
       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1"
       id="path3192"
       transform="matrix(0.8831975,0,0,0.8831975,-10.176787,-27.419028)"
       d="M 48.988969,43.520214 L 41.923252,50.585931 L 34.857535,43.520214 L 41.923252,36.454497 L 48.988969,43.520214 z" />
    <path
       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1"
       id="path3194"
       transform="matrix(0.8831975,0,0,0.8831975,5.3677899,-27.419028)"
       d="M 48.988969,43.520214 L 41.923252,50.585931 L 34.857535,43.520214 L 41.923252,36.454497 L 48.988969,43.520214 z" />
    <path
       style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:2;stroke-miterlimit:4;stroke-dasharray:none;stroke-opacity:1"
       id="path3196"
       transform="matrix(0.8831975,0,0,0.8831975,20.912367,-27.419028)"
       d="M 48.988969,43.520214 L 41.923252,50.585931 L 34.857535,43.520214 L 41.923252,36.454497 L 48.988969,43.520214 z" />
	 <text
       x="-8.4560509"
       y="-27.8654723"
       transform="rotate(90 -8.4560509,-27.8654723)"
       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-8.4560509"
         y="-27.8654723"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
	<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,30.49485"
     id="path2903"
     />
       </g></a>';
}
function DrawRa10Richtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=475;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
    <path
       d="M 0.44013299,26.00912 C 0.77321501,1.0280385 0.77321501,1.0280385 0.77321501,1.0280385 L 15.428783,1.0280385 C 28.752027,7.6896606 24.421972,22.345228 15.428783,26.00912 L 0.44013299,26.00912 z"
       id="path3235"
       style="fill:none;fill-rule:evenodd;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1" />
  	<text
       x="-100"
       y="15.8654723"
transform="matrix(0,1,-1,0,0,0)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-100"
       y="15.14395"

         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,0 L 0,-130.49485"
     id="path2903"
     />
       </g></a>';
}
function DrawRa10Gegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$speed=Signalisierung::Load($element->IdElement)->WertSignalisierung;
	$y=800;
	$tick=$tick+10;
	$tick=str_ireplace(",","." ,$tick );

	return '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">
    <g
     transform="matrix(-1,0,0,-1,0.3330814,26.704077)"
     id="g3239">
    <path
       d="M 0.44013299,26.00912 C 0.77321501,1.0280385 0.77321501,1.0280385 0.77321501,1.0280385 L 15.428783,1.0280385 C 28.752027,7.6896606 24.421972,22.345228 15.428783,26.00912 L 0.44013299,26.00912 z"
       id="path3235"
       style="fill:none;fill-rule:evenodd;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1" />
  </g>
		<text
       x="0.4560509"
       y="50.8654723"
       transform="rotate(-90 -8.4560509,-27.8654723)"

       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial"><tspan
         x="-150.4560509"
         y="00.8654723"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,0"
     id="path2903"
     />
       </g></a>';
}
function drawBridge($element,$mapframe){
		$endelinie=2000-60;
		$diff=$endelinie-50;
		$y=800;


		$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
		if($element->EndeStreckenkilometerElement!=0)
			$tick2=50+$diff*($element->EndeStreckenkilometerElement-floor($element->EndeStreckenkilometerElement));
		else{

			$tick2=50+$diff*($element->StartStreckenkilometerElement+0.01-floor($element->StartStreckenkilometerElement));
		}
		$tick=str_ireplace(",","." ,$tick );
		$tick2=str_ireplace(",","." ,$tick2 );

		$line=&new SvgLine(10,"-110",($tick2-$tick)+10,"-110","stroke:blue;stroke-width:5;fill:none;");
		//$mapframe->addChild($line);
		$tick2=0;
		if($element->EndeStreckenkilometerElement!=0)
			$tick2=50+$diff*($element->EndeStreckenkilometerElement-floor($element->EndeStreckenkilometerElement));
		else{

			$tick2=50+$diff*($element->StartStreckenkilometerElement+0.01-floor($element->StartStreckenkilometerElement));
		}
		$yhalb=($tick2-$tick)/2;
		$tick=str_ireplace(",","." ,$tick );
		$tick2=str_ireplace(",","." ,$tick2 );
		$yhalb=str_ireplace(",","." ,$yhalb );


		$line1=&new SvgLine(10,"-170",$tick2-$tick+10,"-170","stroke:blue;stroke-width:5;fill:none;");
		//$mapframe->addChild($line);
		$line2=&new SvgLine($yhalb+10,"-170",$yhalb+10,"-600","stroke:blue;stroke-width:1;fill:none;");
		//$mapframe->addChild($line);

		//$line3=&new SvgLine($yhalb+10,"-190",$yhalb+10,"-100","stroke-dasharray:20;stroke:blue;stroke-width:1;fill:none;");
		//$mapframe->addChild($line);
		$line4=&new SvgLine($yhalb+10,"-110",$yhalb+10,"500","stroke:blue;stroke-width:1;fill:none;");
		//$mapframe->addChild($line);
		$t=utf8_decode($element->__toString());
		$texter='<text
		       x="'.(-50).'"
		       y="-640"
		       id="text4488"
		       xml:space="preserve"
		       style="font-size:15;font-style:normal;font-weight:normal;fill:blue;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
		       '.$t."</text>";
		//$mapframe->addChild($text);
		$t='km '.number_format($element->StartStreckenkilometerElement,3);
		$texter=$texter.'<text
		       x="'.(-50).'"
		       y="-620"
		       id="text4488"
		       xml:space="preserve"
		       style="font-size:15;font-style:normal;font-weight:normal;fill:blue;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
		       '.$t."</text>";


		return '<g><g transform="translate('.$tick.','.$y.')">'.$line->returnElement().$line1->returnElement().$line2->returnElement().$line4->returnElement().$texter."</g></g>";
//

}
function drawBridgeNotTop($element,$mapframe){
		$endelinie=2000-60;
		$diff=$endelinie-50;
		$y=800;


		$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
		if($element->EndeStreckenkilometerElement!=0)
			$tick2=50+$diff*($element->EndeStreckenkilometerElement-floor($element->EndeStreckenkilometerElement));
		else{

			$tick2=50+$diff*($element->StartStreckenkilometerElement+0.01-floor($element->StartStreckenkilometerElement));
		}
		$tick=str_ireplace(",","." ,$tick );
		$tick2=str_ireplace(",","." ,$tick2 );

		//$line=&new SvgLine(10,"-110",($tick2-$tick)+10,"-110","stroke:blue;stroke-width:5;fill:none;");
                $line=&new SvgLine(0,"-110",0,"-170","stroke:blue;stroke-width:5;fill:none;");
		
		//$mapframe->addChild($line);
		$tick2=0;
		if($element->EndeStreckenkilometerElement!=0)
			$tick2=50+$diff*($element->EndeStreckenkilometerElement-floor($element->EndeStreckenkilometerElement));
		else{

			$tick2=50+$diff*($element->StartStreckenkilometerElement+0.01-floor($element->StartStreckenkilometerElement));
		}
		$yhalb=($tick2-$tick)/2;
		$tick=str_ireplace(",","." ,$tick );
		$tick2=str_ireplace(",","." ,$tick2 );
		$yhalb=str_ireplace(",","." ,$yhalb );


		//$line1=&new SvgLine(10,"-170",$tick2-$tick+10,"-170","stroke:blue;stroke-width:5;fill:none;");
		//$mapframe->addChild($line);
		$line2=&new SvgLine($yhalb+10,"-190",$yhalb+10,"-600","stroke:blue;stroke-width:1;fill:none;");
		//$mapframe->addChild($line);
                $rect=&new SvgRect(-20,-170,40,60,"fill:white;stroke-width:0;");
                $line5=&new SvgLine($tick,"650",$tick2,"650","stroke-dasharray:20;stroke:grey;stroke-opacity:1;stroke-width:1;fill:none;");
		$line3=&new SvgLine($yhalb+10,"-190",$yhalb+10,"-100","stroke-dasharray:20;stroke:blue;stroke-width:1;fill:none;");
		//$mapframe->addChild($line);
		$line4=&new SvgLine($yhalb+10,"-110",$yhalb+10,"500","stroke:blue;stroke-width:1;fill:none;");
		//$mapframe->addChild($line);
		$t=utf8_decode($element->__toString());
		$texter='<text
		       x="'.(-50).'"
		       y="-640"
		       id="text4488"
		       xml:space="preserve"
		       style="font-size:15;font-style:normal;font-weight:normal;fill:blue;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
		       '.$t."</text>";
		//$mapframe->addChild($text);
		$t='km '.number_format($element->StartStreckenkilometerElement,3);
		$texter=$texter.'<text
		       x="'.(-50).'"
		       y="-620"
		       id="text4488"
		       xml:space="preserve"
		       style="font-size:15;font-style:normal;font-weight:normal;fill:blue;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
		       '.$t."</text>";


		return '<g><g transform="translate('.$tick.','.$y.')">'.$rect->returnElement().$line->returnElement().$line2->returnElement().$line3->returnElement().$line4->returnElement().$line5->returnElement().$texter."</g></g>";

                
}
function drawDurchlass($element,$mapframe){
		$endelinie=2000-60;
		$diff=$endelinie-50;
		$y=800;


		$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
		if($element->EndeStreckenkilometerElement!=0)
			$tick2=50+$diff*($element->EndeStreckenkilometerElement-floor($element->EndeStreckenkilometerElement));
		else{

			$tick2=50+$diff*($element->StartStreckenkilometerElement+0.01-floor($element->StartStreckenkilometerElement));
		}
		$tick=str_ireplace(",","." ,$tick );
		$tick2=str_ireplace(",","." ,$tick2 );
                
                $stroke="blue";
		$line=&new SvgLine(-10,"-110",($tick2-$tick)+10,"-110","stroke:$stroke;stroke-width:5;fill:none;");
		//$mapframe->addChild($line);
		$tick2=0;
		if($element->EndeStreckenkilometerElement!=0)
			$tick2=50+$diff*($element->EndeStreckenkilometerElement-floor($element->EndeStreckenkilometerElement));
		else{

			$tick2=50+$diff*($element->StartStreckenkilometerElement+0.01-floor($element->StartStreckenkilometerElement));
		}
		$yhalb=($tick2-$tick)/2;
		$tick=str_ireplace(",","." ,$tick );
		$tick2=str_ireplace(",","." ,$tick2 );
		$yhalb=str_ireplace(",","." ,$yhalb );

                
		$line1=&new SvgLine(-10,"-170",$tick2-$tick+10,"-170","stroke:$stroke;stroke-width:5;fill:none;");
		//$mapframe->addChild($line);
		$line2=&new SvgLine($yhalb+10,"-170",$yhalb+10,"-600","stroke:$stroke;stroke-width:1;fill:none;");
		//$mapframe->addChild($line);

		//$line3=&new SvgLine($yhalb+10,"-190",$yhalb+10,"-100","stroke-dasharray:20;stroke:$stroke;stroke-width:1;fill:none;");
		//$mapframe->addChild($line);
		$line4=&new SvgLine($yhalb+10,"-110",$yhalb+10,"500","stroke:$stroke;stroke-width:1;fill:none;");
		//$mapframe->addChild($line);
		$t=utf8_decode("DL");
		$texter='<text
		       x="'.(-50).'"
		       y="520"
		       id="text4488"
		       xml:space="preserve"
		       style="font-size:15;font-style:normal;font-weight:normal;fill:'.$stroke.';fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
		       '.$t."</text>";
		//$mapframe->addChild($text);
		$t='km '.number_format($element->StartStreckenkilometerElement,3);
		$texter=$texter.'<text
		       x="'.(-50).'"
		       y="540"
		       id="text4488"
		       xml:space="preserve"
		       style="font-size:15;font-style:normal;font-weight:normal;fill:'.$stroke.';fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
		       '.$t."</text>";


		return '<g><g transform="translate('.$tick.','.$y.')">'.$line->returnElement().$line1->returnElement().$line2->returnElement().$line4->returnElement().$texter."</g></g>";
//

}
function drawTunnel($element,$mapframe){
		$endelinie=2000-60;
		$diff=$endelinie-50;

		$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
		$tick2=50+$diff*($element->EndeStreckenkilometerElement-floor($element->EndeStreckenkilometerElement));
		$tick=str_ireplace(",","." ,$tick );
		$tick2=str_ireplace(",","." ,$tick2 );

		$line=&new SvgLine($tick,"600",$tick,"700","stroke:brown;stroke-width:5;fill:none;");
		$mapframe->addChild($line);
		$tick2=0;
		if($element->EndeStreckenkilometerElement!=0)
			$tick2=50+$diff*($element->EndeStreckenkilometerElement-floor($element->EndeStreckenkilometerElement));
		else{

			$tick2=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
		}
		$tick=str_ireplace(",","." ,$tick );
		$tick2=str_ireplace(",","." ,$tick2 );

		$line=&new SvgLine($tick2,"600",$tick2,"700","stroke:brown;stroke-width:5;fill:none;");
		$mapframe->addChild($line);
		$rect=&new SvgRect($tick+3,"630",$tick2-$tick-6,"40","fill:white;stroke-width:0;");
		$mapframe->addChild($rect);
		$line=&new SvgLine($tick,"650",$tick2,"650","stroke-dasharray:20;stroke:grey;stroke-opacity:1;stroke-width:1;fill:none;");
		$mapframe->addChild($line);
		$t=utf8_decode($element->__toString());
		$text=&new SvgText($tick-50,"150",$t,"font-size:15;font-style:normal;font-weight:normal;fill:brown;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial");
		$mapframe->addChild($text);
		$t='km '.number_format($element->StartStreckenkilometerElement,3);
		$text=&new SvgText($tick-50,"180",$t,"font-size:15;font-style:normal;font-weight:normal;fill:brown;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial");
		$mapframe->addChild($text);
}
function drawTrack($mapframe,$kilometer,$ende,$streckenendeelement,$vollstaendig){


	$kilometerneu=0;
	$test=0;
	if($kilometer==0){
			$kilometerneu=$kilometer;


	}
        elseif(ceil($kilometer*10)/10>$kilometer){
		$kilometerneu=ceil($kilometer*10)/10;

	}
	elseif($vollstaendig==1)
		$kilometerneu=$kilometer;
	
        else{           
            
			$kilometerneu=$kilometer+0.1;


	}
        
	$start=2000*($kilometer-floor($kilometer))-50;
	//exit($kilometer-floor($kilometer));
	$startneu=0;
	if($kilometerneu>0 && $vollstaendig==0){
		if($kilometer<=$streckenendeelement->StartStreckenkilometerElement){
			$tick=$start;
			//print_r($tick."<br>");
			$tick=str_ireplace(",","." ,$tick );

			$line=&new SvgLine($tick,"100",$tick,"1075","stroke-dasharray:20;stroke:grey;stroke-opacity:1;stroke-width:1;fill:none;");
			$mapframe->addChild($line);
			$t="km ".(number_format($kilometer,3));
			$text=&new SvgText($tick-20,"80",$t,"font-size:15;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial");
			$mapframe->addChild($text);

			$startneu=2000*($kilometerneu-floor($kilometerneu))+50;
		}


	}
	else{
		$startneu=$start;
	}
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$step=$diff/10;

	if($streckenendeelement && $streckenendeelement->StartStreckenkilometerElement<=$ende){
		$endelinie=50+$diff*($streckenendeelement->StartStreckenkilometerElement-floor($streckenendeelement->StartStreckenkilometerElement));
			//print_r($tick."<br>");
			$endelinie=str_ireplace(",","." ,$endelinie );

			$line25=&new SvgLine($endelinie,"100",$endelinie,"1075","stroke-dasharray:20;stroke:grey;stroke-opacity:1;stroke-width:1;fill:none;");
			$mapframe->addChild($line25);
			$t="km ".(number_format($streckenendeelement->StartStreckenkilometerElement,3));
			$text25=&new SvgText($endelinie-20,"80",$t,"font-size:15;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial");
			$mapframe->addChild($text25);

	}
		$start=str_ireplace(",","." ,$start );

	$line=&new SvgLine($start,"650",$endelinie,"650");
	$mapframe->addChild($line);



	$zaehlmich=0;
	for($zaehler=50;$zaehler<=$endelinie;$zaehler+=$step){
		if($zaehler>=$start){
			$tick=$zaehler;
			$tick=str_ireplace(",","." ,$tick );

			//print_r($tick."<br>");
			$line=&new SvgLine($tick,"100",$tick,"1075","stroke-dasharray:20;stroke:grey;stroke-opacity:1;stroke-width:1;fill:none;");
			$mapframe->addChild($line);
			$t="km ".(number_format($kilometerneu+$zaehlmich*0.1,3));
			$text=&new SvgText($tick-20,"80",$t,"font-size:18;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial");
			$mapframe->addChild($text);
			$zaehlmich+=1;
		}

	}
}

function drawCrossing($element,$mapframe,$buezaehler){
//exit($element->StartStreckenkilometerElement);
		$endelinie=2000-60;
		$diff=$endelinie-50;
$y=800;
		$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
		$tick=str_ireplace(",","." ,$tick );
                
                //Beginn des BÜ
		$line=&new SvgLine(10,"-600",10,"+200","stroke:red;stroke-width:4;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0");
		//$mapframe->addChild($line);
		$tick2=0;
		if($element->EndeStreckenkilometerElement!=0)
			$tick2=50+$diff*($element->EndeStreckenkilometerElement-floor($element->EndeStreckenkilometerElement));
		else{

			$tick2=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
		}
		$tick=str_ireplace(",","." ,$tick );
		$tick2=str_ireplace(",","." ,$tick2 );
                //Ende des BÜ
		$line2=&new SvgLine($tick2-$tick+10,"-600",$tick2-$tick+10,"+200","stroke:red;stroke-width:4;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0");
		//$mapframe->addChild($line2);
		$t=utf8_decode($element->__toString());
                $andreaskreuz1="";
                $andreaskreuz2="";
                $andreaskreuz3="";
                $andreaskreuz4="";
                $lz1="";
                $lz2="";
                $lz3="";
                $lz4="";
                $schranke="";
		if($element->ElementtypIdElementtyp==33){
			if($element->NameElement=="")
                            $t=("Privat-BÜ");
                        else
                            $t=utf8_decode($element->NameElement);
                        
                        
                        
		}
                if($element->ElementtypIdElementtyp==32){
                    $bu=Bahnuebergang::LoadByElementIdElement($element->IdElement);
                    //nur Lichtzeichen    
                    if($bu && $bu->BahnuebergangSicherungseinrichtungIdBahnuebergangSicherungseinri==5)
                    {
                        $andreaskreuz1=drawAndreaskreuz(-870,-350);
                        $andreaskreuz2=drawAndreaskreuz(-815,-200);
                        $andreaskreuz3=drawAndreaskreuz(-870,-200);
                        $andreaskreuz4=drawAndreaskreuz(-815,-350);
                        $lz1=drawLz(-80,-830);
                        $lz2=drawLz(-20,-830);
                        $lz3=drawLzDown(-80,-770);
                        $lz4=drawLzDown(-20,-770);
                    }
                    //Lz+Halbschranken
                    elseif($bu && $bu->BahnuebergangSicherungseinrichtungIdBahnuebergangSicherungseinri==3)
                    {
                        $andreaskreuz1=drawAndreaskreuz(-870,-350);
                        $andreaskreuz2=drawAndreaskreuz(-815,-200);
                        $andreaskreuz3=drawAndreaskreuz(-870,-200);
                        $andreaskreuz4=drawAndreaskreuz(-815,-350);
                        $lz1=drawLz(-80,-830);
                        $lz2=drawLz(-20,-830);
                        $lz3=drawLzDown(-80,-770);
                        $lz4=drawLzDown(-20,-770);
                        $schranke=drawSchranke(-900,-350);
                    }
                   
                    //Bli+Halbschranken
                    elseif($bu && $bu->BahnuebergangSicherungseinrichtungIdBahnuebergangSicherungseinri==3)
                    {
                        $andreaskreuz1=drawAndreaskreuz(-870,-350);
                        $andreaskreuz2=drawAndreaskreuz(-815,-200);
                        $andreaskreuz3=drawAndreaskreuz(-870,-200);
                        $andreaskreuz4=drawAndreaskreuz(-815,-350);
                        $lz1=drawLz(-80,-830);
                        $lz2=drawLz(-20,-830);
                        $lz3=drawLzDown(-80,-770);
                        $lz4=drawLzDown(-20,-770);
                    }
                    //Bli
                    elseif($bu && $bu->BahnuebergangSicherungseinrichtungIdBahnuebergangSicherungseinri==2)
                    {
                        $andreaskreuz1=drawAndreaskreuz(-900,-350);
                        $andreaskreuz2=drawAndreaskreuz(-805,-200);
                        $andreaskreuz3=drawAndreaskreuz(-900,-200);
                        $andreaskreuz4=drawAndreaskreuz(-805,-350);
                        $lz1=drawBli(-160,-950);
                        $lz2=drawBli(-65,-950);
                        $lz3=drawBli(-160,-890);
                        $lz4=drawBli(-65,-890);
                    }
                    //Bli+Halbschranken
                    elseif($bu && $bu->BahnuebergangSicherungseinrichtungIdBahnuebergangSicherungseinri==6)
                    {
                        $andreaskreuz1=drawAndreaskreuz(-900,-350);
                        $andreaskreuz2=drawAndreaskreuz(-805,-200);
                        $andreaskreuz3=drawAndreaskreuz(-900,-200);
                        $andreaskreuz4=drawAndreaskreuz(-805,-350);
                        $lz1=drawBli(-160,-950);
                        $lz2=drawBli(-65,-950);
                        $lz3=drawBli(-160,-890);
                        $lz4=drawBli(-65,-890);
                        $schranke=drawSchranke(-900,-350);
                    }
                    //Vollschranken
                    elseif($bu && $bu->BahnuebergangSicherungseinrichtungIdBahnuebergangSicherungseinri==4)
                    {
                        $andreaskreuz1=drawAndreaskreuz(-900,-350);
                        $andreaskreuz2=drawAndreaskreuz(-805,-200);
                        $andreaskreuz3=drawAndreaskreuz(-900,-200);
                        $andreaskreuz4=drawAndreaskreuz(-805,-350);
                        
                        $schranke=drawVollschranke(-900,-350);
                    }
               
                    
                }
		if($element->ElementtypIdElementtyp==23){
			if($element->NameElement=="")
                            $t=("Feldweg-BÜ");
                        else
                            $t=utf8_decode($element->NameElement);
                        $bu=Bahnuebergang::LoadByElementIdElement($element->IdElement);
                        if($bu){
                            if($bu->BahnuebergangWegeartIdBahnuebergangWegeart==6 || $bu->BahnuebergangWegeartIdBahnuebergangWegeart==7)
                            {
                                $andreaskreuz1=drawAndreaskreuz(-870,-300);
                                $andreaskreuz2=drawAndreaskreuz(-815,-250);
                            }
                            else{
                                $andreaskreuz1=drawAndreaskreuz(-870,-300);
                                $andreaskreuz2=drawAndreaskreuz(-815,-250);
                                $andreaskreuz3=drawAndreaskreuz(-870,-250);
                                $andreaskreuz4=drawAndreaskreuz(-815,-300);
                                
                            }
                        }
                        
		}
                
		if($element->ElementtypIdElementtyp==34){
			if($element->NameElement=="")
                            $t=("Fußweg-BÜ");
                        else
                            $t=utf8_decode($element->NameElement);
		}

		$texter="";
		if($buezaehler % 2==0)

			$texter='<text
		       x="'.(-50).'"
		       y="-700"
		       id="text4488"
		       xml:space="preserve"
		       style="font-size:15;font-style:normal;font-weight:normal;fill:red;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
		       '.$t."</text>";
		else{
			$texter='<text
		       x="'.(-50).'"
		       y="-680"
		       id="text4488"
		       xml:space="preserve"
		       style="font-size:15;font-style:normal;font-weight:normal;fill:red;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
		       '.$t."</text>";
		}
		if($buezaehler % 2==0)
			$texter=$texter.'<text
	       x="'.(-50).'"
	       y="-680"
	       id="text4488"
	       xml:space="preserve"
	       style="font-size:15;font-style:normal;font-weight:normal;fill:red;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
	       km '.number_format($element->StartStreckenkilometerElement,3)."</text>";
		else{
			$texter=$texter.'<text
		       x="'.(-50).'"
		       y="-660"
		       id="text4488"
		       xml:space="preserve"
		       style="font-size:15;font-style:normal;font-weight:normal;fill:red;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">
		       km '.number_format($element->StartStreckenkilometerElement,3)."</text>";
		}
		
		return '<g><g transform="translate('.$tick.','.$y.')">'.$line->returnElement().$line2->returnElement().$texter.$andreaskreuz1.$andreaskreuz2.$andreaskreuz3.$andreaskreuz4.$lz1.$lz2.$lz3.$lz4.$schranke."</g></g>";




}
function drawSignal(){

}
function drawVollschranke($x,$y){
    return '<g transform="translate('.$x.','.$y.')"><g
     transform="translate(-790,-450)"
     id="g4303">
     <path
     d="m 1633.4746,584.74576 c 121.8752,0 119.1052,0 119.1052,0 l 0,1.58898"
     id="path4186"
     style="fill:none;stroke:#ff0000;stroke-width:2" />
  <path
     d="m 1632.9068,737.06831 c 123.2994,0 120.497,0 120.497,0 l 0,-0.16365"
     id="path4186-1"
     style="fill:none;stroke:#ff0000;stroke-width:2" />

  </g></g>';

}
function drawSchranke($x,$y){
    return '<g transform="translate('.$x.','.$y.')"><g
     transform="translate(-790,-450)"
     id="g4303">
    <path
       d="m 1633.4746,584.74576 c 69.9152,0 68.3262,0 68.3262,0 l 0,1.58898"
       id="path4186"
       style="fill:none;stroke:#ff0000;stroke-width:2" />
    <path
       d="m 1704.1844,735.31568 c 50.3641,0 49.2194,0 49.2194,0 l 0,1.58898"
       id="path4186-1"
       style="fill:none;stroke:#ff0000;stroke-width:2" />
  </g></g>';

}
function drawBli($x,$y){
    return '<g transform="translate('.$x.','.$y.')"><g
     transform="translate(-1631.4392,143.81833)"
     id="g4303">
    <rect
       width="52.808292"
       height="38.201748"
       ry="0"
       x="1722.389"
       y="616.40613"
       id="rect157"
       style="fill:#000000;fill-opacity:1;stroke:#ff0000;stroke-width:2.9000001;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none" />
    <path
       d="m 1759.0587,636.63057 a 10.62295,8.9886498 0 0 1 -21.2459,0 10.62295,8.9886498 0 1 1 21.2459,0 z"
       id="path159"
       style="fill:#ff0000;fill-opacity:1;stroke:none" />
  </g>
</g>';
}
function drawLz($x,$y){
    return '<g transform="translate('.$x.','.$y.')"><g
     transform="translate(-626.05931,189.08898)"
     id="g3905">
    <rect
       width="24.718775"
       height="46.066811"
       ry="0"
       x="674.14838"
       y="449.45209"
       id="rect3115"
       style="fill:#000000;fill-opacity:1;stroke:none" />
    <path
       d="m 714.59729,432.59836 a 8.9886456,8.9886456 0 1 1 -17.97729,0 8.9886456,8.9886456 0 1 1 17.97729,0 z"
       transform="translate(-17.97729,49.43755)"
       id="path3885"
       style="fill:#ff0000;fill-opacity:1;stroke:none" />
    <path
       d="m 714.59729,432.59836 a 8.9886456,8.9886456 0 1 1 -17.97729,0 8.9886456,8.9886456 0 1 1 17.97729,0 z"
       transform="translate(-17.977278,28.089531)"
       id="path3885-1"
       style="fill:#ffff00;fill-opacity:1;stroke:none" />
  </g></g>

';
    
}
function drawLzDown($x,$y){
    return '<g transform="translate('.$x.','.$y.')"><g
     transform="translate(-626.05931,189.08898)"
     id="g3905">
    <rect
       width="24.718775"
       height="46.066811"
       ry="0"
       x="674.14838"
       y="449.45209"
       id="rect3115"
       style="fill:#000000;fill-opacity:1;stroke:none" />
    <path
       d="m 714.59729,432.59836 a 8.9886456,8.9886456 0 1 1 -17.97729,0 8.9886456,8.9886456 0 1 1 17.97729,0 z"
       transform="translate(-17.97729,49.43755)"
       id="path3885"
       style="fill:#ffff00;fill-opacity:1;stroke:none" />
    <path
       d="m 714.59729,432.59836 a 8.9886456,8.9886456 0 1 1 -17.97729,0 8.9886456,8.9886456 0 1 1 17.97729,0 z"
       transform="translate(-17.977278,28.089531)"
       id="path3885-1"
       style="fill:#ff0000;fill-opacity:1;stroke:none" />
  </g></g>

';
    
}
function drawAndreaskreuz($x,$y){
    return '<g transform="translate('.$x.','.$y.')"><g
     transform="matrix(0.04570612,0,0,0.04570612,841.85737,117.88488)"
     id="layer1">
    <path
       d="m 93.699335,210.11445 95.212955,164.77919 -94.15567,163.986 90.52193,52.14304 64.82856,-111.17112 63.58926,111.26142 91.81018,-52.83596 -95.38017,-163.50588 94.99328,-163.45102 -89.21189,-54.84894 -65.75735,113.34204 -64.34515,-111.82073 -92.105935,52.12196 z"
       id="path1890"
       style="fill:#ffffff;fill-opacity:1;fill-rule:evenodd;stroke:#000000;stroke-width:6px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1" />
    <path
       d="M 94.311338,211.92538 187.08494,159.21453 98.120108,4.9493054 5.7746385,58.534605 94.311338,211.92538 z"
       id="path1882"
       style="fill:#cc0000;fill-opacity:1;fill-rule:evenodd;stroke:none" />
    <path
       d="m 401.99432,744.3627 92.7736,-52.71085 -88.96483,-154.26522 -92.34547,53.5853 88.5367,153.39077 z"
       id="path1884"
       style="fill:#cc0000;fill-opacity:1;fill-rule:evenodd;stroke:none" />
    <path
       d="m 98.00572,744.36271 -92.7736,-52.71085 88.96483,-154.26522 92.34547,53.5853 -88.5367,153.39077 z"
       id="path1886"
       style="fill:#cc0000;fill-opacity:1;fill-rule:evenodd;stroke:none" />
    <path
       d="M 405.4739,212.22565 312.7003,159.5148 401.66513,5.249578 494.0106,58.83488 405.4739,212.22565 z"
       id="path1888"
       style="fill:#cc0000;fill-opacity:1;fill-rule:evenodd;stroke:none" />
  </g></g>
';
    
}
function DrawSwitchRechtsRichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$y=800;
	$tick=$tick+15;
	$tick=str_ireplace(",","." ,$tick );

	$texter= '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">


<g
       id="g3672"
       transform="translate(0,-448)">
      <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="M -0.35714286,0.16590982 C 47.021059,27.519727 47.021059,27.519727 47.021059,27.519727"
           id="path2820"
           transform="translate(0,308.2677)" />
        <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="m 30.357143,17.66591 c 0,-17.50000018 0,-17.50000018 0,-17.50000018"
           id="path2822"
           transform="translate(0,308.2677)" />
        <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="M 0,-0.19123304 30,0.16590982"
           id="path2824"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:1.01015258;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="M 15.914492,0.35064988 C 11.518568,0.51744878 7.0031927,0.09928572 2.6720238,0.83994252 3.1646408,2.8649293 7.0573126,3.5026706 8.7112526,5.028738 15.517886,8.9330307 22.22483,13.030373 29.156961,16.702494 c 1.545491,-0.786314 0.415637,-3.639323 0.8681,-5.113897 -0.166172,-3.7046678 0.516432,-7.8158655 -0.34724,-11.25373075 -4.587776,0.005261 -9.175553,0.0105224 -13.763329,0.0157836 z"
           id="path3662"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="M 0.97699978,-0.02267938 C 0.5662845,0.12078779 0.68869094,0.66609528 1.0440802,0.7921507 1.4522564,0.98720409 1.8213041,1.4405342 2.302825,1.3366861 2.7093554,1.0690577 2.4131107,0.54750397 2.2911835,0.21048065 2.0282654,-0.15505881 1.4995679,0.06986704 1.1131336,-0.04240892 c -0.04614,-0.0026303 -0.090454,0.016804 -0.13613382,0.01972954 z"
           id="path3664"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="m 2.5849574,-0.05227369 c -0.4830665,0.0122228 -0.4945744,0.79547142 0,0.79510054 0.6598513,0.0835556 0.6949665,-0.83915543 0,-0.79510054 z"
           id="path3666"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="m -0.36364167,306.94283 c -0.24741597,0.20067 -0.0373847,0.54787 -0.32144088,0.71975 -0.1983457,0.3414 -0.67179785,0.81989 -0.2566347,1.16442 15.78150425,9.10052 31.54473025,18.23434 47.33906325,27.31161 0.509462,0.19596 0.687379,-0.43807 0.870073,-0.77537 0.222525,-0.31269 0.04102,-0.71094 -0.308883,-0.82324 -5.289133,-3.09074 -10.604317,-6.13894 -15.910774,-9.20331 -0.0013,-5.74459 -0.0027,-11.48918 -0.0039,-17.23376 -0.02883,-0.42909 -0.514727,-0.36905 -0.80102,-0.41432 -0.135535,-0.30577 -0.419003,-0.50078 -0.779317,-0.46364 -9.866666,-0.11444 -19.7335499,-0.23333 -29.60023194,-0.35514 -0.0756299,0.0243 -0.15125982,0.0487 -0.22688973,0.073 z"
           id="path3668" />
        <path
           id="path3682"
           d="m -22.142861,308.06963 c 78.571429,0 78.571429,0 78.571429,0"
           style="fill:none;stroke:#000000;stroke-width:2.12610316px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1" />
      </g>

';
	   $texter.='     <text
       x="0"
       y="46.49485"
       transform="rotate(90 0,46.49485)"
       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">';

if($element->NameElement!=""){
$texter.='<tspan

         dy="0"
         id="tspan4490">'.utf8_decode($element->NameElement).'</tspan>';

}
$texter.='<tspan
         x="-1.4093429"
         y="65.49485"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,-140"
     id="path2903"
     />
	  </g></a>

	';

	return $texter;
}
function DrawSwitchLinksRichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$y=800;
	$tick=$tick+15;
	$tick=str_ireplace(",","." ,$tick );

	$texter= '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">


<g
       id="g3672"
       transform="matrix(1,0,0,-1,0,168.08141)">
      <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="M -0.35714286,0.16590982 C 47.021059,27.519727 47.021059,27.519727 47.021059,27.519727"
           id="path2820"
           transform="translate(0,308.2677)" />
        <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="m 30.357143,17.66591 c 0,-17.50000018 0,-17.50000018 0,-17.50000018"
           id="path2822"
           transform="translate(0,308.2677)" />
        <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="M 0,-0.19123304 30,0.16590982"
           id="path2824"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:1.01015258;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="M 15.914492,0.35064988 C 11.518568,0.51744878 7.0031927,0.09928572 2.6720238,0.83994252 3.1646408,2.8649293 7.0573126,3.5026706 8.7112526,5.028738 15.517886,8.9330307 22.22483,13.030373 29.156961,16.702494 c 1.545491,-0.786314 0.415637,-3.639323 0.8681,-5.113897 -0.166172,-3.7046678 0.516432,-7.8158655 -0.34724,-11.25373075 -4.587776,0.005261 -9.175553,0.0105224 -13.763329,0.0157836 z"
           id="path3662"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="M 0.97699978,-0.02267938 C 0.5662845,0.12078779 0.68869094,0.66609528 1.0440802,0.7921507 1.4522564,0.98720409 1.8213041,1.4405342 2.302825,1.3366861 2.7093554,1.0690577 2.4131107,0.54750397 2.2911835,0.21048065 2.0282654,-0.15505881 1.4995679,0.06986704 1.1131336,-0.04240892 c -0.04614,-0.0026303 -0.090454,0.016804 -0.13613382,0.01972954 z"
           id="path3664"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="m 2.5849574,-0.05227369 c -0.4830665,0.0122228 -0.4945744,0.79547142 0,0.79510054 0.6598513,0.0835556 0.6949665,-0.83915543 0,-0.79510054 z"
           id="path3666"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="m -0.36364167,306.94283 c -0.24741597,0.20067 -0.0373847,0.54787 -0.32144088,0.71975 -0.1983457,0.3414 -0.67179785,0.81989 -0.2566347,1.16442 15.78150425,9.10052 31.54473025,18.23434 47.33906325,27.31161 0.509462,0.19596 0.687379,-0.43807 0.870073,-0.77537 0.222525,-0.31269 0.04102,-0.71094 -0.308883,-0.82324 -5.289133,-3.09074 -10.604317,-6.13894 -15.910774,-9.20331 -0.0013,-5.74459 -0.0027,-11.48918 -0.0039,-17.23376 -0.02883,-0.42909 -0.514727,-0.36905 -0.80102,-0.41432 -0.135535,-0.30577 -0.419003,-0.50078 -0.779317,-0.46364 -9.866666,-0.11444 -19.7335499,-0.23333 -29.60023194,-0.35514 -0.0756299,0.0243 -0.15125982,0.0487 -0.22688973,0.073 z"
           id="path3668" />
        <path
           id="path3682"
           d="m -22.142861,308.06963 c 78.571429,0 78.571429,0 78.571429,0"
           style="fill:none;stroke:#000000;stroke-width:2.12610316px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1" />
      </g>

';
	   $texter.='     <text
       x="0"
       y="46.49485"
       transform="rotate(90 0,46.49485)"
       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">';

if($element->NameElement!=""){
$texter.='<tspan

         dy="0"
         id="tspan4490">'.utf8_decode($element->NameElement).'</tspan>';

}
$texter.='<tspan
         x="-1.4093429"
         y="65.49485"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,-140"
     id="path2903"
     />
	  </g></a>

	';

	return $texter;
}
function DrawSwitchLinksGegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$y=800;
	$tick=$tick+15;
	$tick=str_ireplace(",","." ,$tick );

	$texter= '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">


<g
       id="g3672"
       transform="matrix(-1,0,0,1,0,-448)">
      <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="M -0.35714286,0.16590982 C 47.021059,27.519727 47.021059,27.519727 47.021059,27.519727"
           id="path2820"
           transform="translate(0,308.2677)" />
        <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="m 30.357143,17.66591 c 0,-17.50000018 0,-17.50000018 0,-17.50000018"
           id="path2822"
           transform="translate(0,308.2677)" />
        <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="M 0,-0.19123304 30,0.16590982"
           id="path2824"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:1.01015258;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="M 15.914492,0.35064988 C 11.518568,0.51744878 7.0031927,0.09928572 2.6720238,0.83994252 3.1646408,2.8649293 7.0573126,3.5026706 8.7112526,5.028738 15.517886,8.9330307 22.22483,13.030373 29.156961,16.702494 c 1.545491,-0.786314 0.415637,-3.639323 0.8681,-5.113897 -0.166172,-3.7046678 0.516432,-7.8158655 -0.34724,-11.25373075 -4.587776,0.005261 -9.175553,0.0105224 -13.763329,0.0157836 z"
           id="path3662"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="M 0.97699978,-0.02267938 C 0.5662845,0.12078779 0.68869094,0.66609528 1.0440802,0.7921507 1.4522564,0.98720409 1.8213041,1.4405342 2.302825,1.3366861 2.7093554,1.0690577 2.4131107,0.54750397 2.2911835,0.21048065 2.0282654,-0.15505881 1.4995679,0.06986704 1.1131336,-0.04240892 c -0.04614,-0.0026303 -0.090454,0.016804 -0.13613382,0.01972954 z"
           id="path3664"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="m 2.5849574,-0.05227369 c -0.4830665,0.0122228 -0.4945744,0.79547142 0,0.79510054 0.6598513,0.0835556 0.6949665,-0.83915543 0,-0.79510054 z"
           id="path3666"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="m -0.36364167,306.94283 c -0.24741597,0.20067 -0.0373847,0.54787 -0.32144088,0.71975 -0.1983457,0.3414 -0.67179785,0.81989 -0.2566347,1.16442 15.78150425,9.10052 31.54473025,18.23434 47.33906325,27.31161 0.509462,0.19596 0.687379,-0.43807 0.870073,-0.77537 0.222525,-0.31269 0.04102,-0.71094 -0.308883,-0.82324 -5.289133,-3.09074 -10.604317,-6.13894 -15.910774,-9.20331 -0.0013,-5.74459 -0.0027,-11.48918 -0.0039,-17.23376 -0.02883,-0.42909 -0.514727,-0.36905 -0.80102,-0.41432 -0.135535,-0.30577 -0.419003,-0.50078 -0.779317,-0.46364 -9.866666,-0.11444 -19.7335499,-0.23333 -29.60023194,-0.35514 -0.0756299,0.0243 -0.15125982,0.0487 -0.22688973,0.073 z"
           id="path3668" />
        <path
           id="path3682"
           d="m -22.142861,308.06963 c 78.571429,0 78.571429,0 78.571429,0"
           style="fill:none;stroke:#000000;stroke-width:2.12610316px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1" />
      </g>

';
	   $texter.='     <text
       x="0"
       y="46.49485"
       transform="rotate(90 0,46.49485)"
       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">';

if($element->NameElement!=""){
$texter.='<tspan

         dy="0"
         id="tspan4490">'.utf8_decode($element->NameElement).'</tspan>';

}
$texter.='<tspan
         x="-1.4093429"
         y="65.49485"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,-140"
     id="path2903"
     />
	  </g></a>

	';

	return $texter;
}
function DrawSwitchRechtsGegenrichtung($element){
	$endelinie=2000-60;
	$diff=$endelinie-50;
	$tick=50+$diff*($element->StartStreckenkilometerElement-floor($element->StartStreckenkilometerElement));
	$y=800;
	$tick=$tick+15;
	$tick=str_ireplace(",","." ,$tick );

	$texter= '<a xlink:href="../f/elemente_view.php?intIdElement='.$element->IdElement.'" xlink:type="simple" xlink:show="new" >
		<g transform="translate('.$tick.','.$y.')">


<g
       id="g3672"
       transform="matrix(-1,0,0,-1,0,168)">
      <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="M -0.35714286,0.16590982 C 47.021059,27.519727 47.021059,27.519727 47.021059,27.519727"
           id="path2820"
           transform="translate(0,308.2677)" />
        <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="m 30.357143,17.66591 c 0,-17.50000018 0,-17.50000018 0,-17.50000018"
           id="path2822"
           transform="translate(0,308.2677)" />
        <path
           style="fill:none;stroke:#000000;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1"
           d="M 0,-0.19123304 30,0.16590982"
           id="path2824"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:1.01015258;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="M 15.914492,0.35064988 C 11.518568,0.51744878 7.0031927,0.09928572 2.6720238,0.83994252 3.1646408,2.8649293 7.0573126,3.5026706 8.7112526,5.028738 15.517886,8.9330307 22.22483,13.030373 29.156961,16.702494 c 1.545491,-0.786314 0.415637,-3.639323 0.8681,-5.113897 -0.166172,-3.7046678 0.516432,-7.8158655 -0.34724,-11.25373075 -4.587776,0.005261 -9.175553,0.0105224 -13.763329,0.0157836 z"
           id="path3662"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="M 0.97699978,-0.02267938 C 0.5662845,0.12078779 0.68869094,0.66609528 1.0440802,0.7921507 1.4522564,0.98720409 1.8213041,1.4405342 2.302825,1.3366861 2.7093554,1.0690577 2.4131107,0.54750397 2.2911835,0.21048065 2.0282654,-0.15505881 1.4995679,0.06986704 1.1131336,-0.04240892 c -0.04614,-0.0026303 -0.090454,0.016804 -0.13613382,0.01972954 z"
           id="path3664"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="m 2.5849574,-0.05227369 c -0.4830665,0.0122228 -0.4945744,0.79547142 0,0.79510054 0.6598513,0.0835556 0.6949665,-0.83915543 0,-0.79510054 z"
           id="path3666"
           transform="translate(0,308.2677)" />
        <path
           style="fill:#000000;fill-opacity:1;stroke:#000000;stroke-width:0.12626907;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:none"
           d="m -0.36364167,306.94283 c -0.24741597,0.20067 -0.0373847,0.54787 -0.32144088,0.71975 -0.1983457,0.3414 -0.67179785,0.81989 -0.2566347,1.16442 15.78150425,9.10052 31.54473025,18.23434 47.33906325,27.31161 0.509462,0.19596 0.687379,-0.43807 0.870073,-0.77537 0.222525,-0.31269 0.04102,-0.71094 -0.308883,-0.82324 -5.289133,-3.09074 -10.604317,-6.13894 -15.910774,-9.20331 -0.0013,-5.74459 -0.0027,-11.48918 -0.0039,-17.23376 -0.02883,-0.42909 -0.514727,-0.36905 -0.80102,-0.41432 -0.135535,-0.30577 -0.419003,-0.50078 -0.779317,-0.46364 -9.866666,-0.11444 -19.7335499,-0.23333 -29.60023194,-0.35514 -0.0756299,0.0243 -0.15125982,0.0487 -0.22688973,0.073 z"
           id="path3668" />
        <path
           id="path3682"
           d="m -22.142861,308.06963 c 78.571429,0 78.571429,0 78.571429,0"
           style="fill:none;stroke:#000000;stroke-width:2.12610316px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1" />
      </g>

';
	   $texter.='     <text
       x="0"
       y="46.49485"
       transform="rotate(90 0,46.49485)"
       id="text4488"
       xml:space="preserve"
       style="font-size:16px;font-style:normal;font-weight:normal;fill:#000000;fill-opacity:1;stroke:none;stroke-width:1px;stroke-linecap:butt;stroke-linejoin:miter;stroke-opacity:1;font-family:Arial">';

if($element->NameElement!=""){
$texter.='<tspan

         dy="0"
         id="tspan4490">'.utf8_decode($element->NameElement).'</tspan>';

}
$texter.='<tspan
         x="-1.4093429"
         y="65.49485"
         id="tspan4490">km '.number_format($element->StartStreckenkilometerElement,3).'</tspan></text>
<path
     style="fill:none;stroke:#000000;stroke-width:1;stroke-linecap:butt;stroke-linejoin:miter;stroke-miterlimit:4;stroke-opacity:1;stroke-dasharray:8, 8;stroke-dashoffset:0"
     d="m 0,150 L 0,-140"
     id="path2903"
     />
	  </g></a>

	';

	return $texter;
}
function drawStation($element){

	if (Elementdateien::CountByElementIdElement($element->IdElement)>0) {
		foreach(Elementdateien::LoadArrayByElementIdElement($element->IdElement) as $elementdatei){
					$dateipfad=str_ireplace("S:\\","/home/RSE_EIU/" ,$elementdatei->DateiElementDateien);
					$dateipfad=(str_ireplace("\\","/" ,$dateipfad ));

                       
                                        //print($dateipfad);
			if(file_exists($dateipfad) && stripos($elementdatei->DateiElementDateien,"bahnhofsplan")>0){

					$im=imagecreatefromjpeg($dateipfad);
					imagejpeg($im,"../tmp/test".$element->IdElement.".jpg");
					imagedestroy($im);

					return '<g id="layer1"><image
						     xlink:href="../tmp/test'.$element->IdElement.'.jpg"
						     x="52.588234"
						     y="1159.3273"
						     width="1342.7726"
						     height="312.04413"
						     id="image9522" /></g>
						';
			}

		}
	}
	return "";
}
?>
