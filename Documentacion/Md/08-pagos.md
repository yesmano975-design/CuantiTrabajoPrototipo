Pagos Smanale

## CcptLos pagos se generan por semana (lunes a sábado). doing es eía d.Solo `estadoConcion= 'cnfido'`tnn eáculoContolador

`ntroller/PagoCotrler.php` — aceso: solo `administr`cón (`?accin=`)Métdo Descripción |------------------------------------|ndx` (efult)GET|Cagas,renderiza vista gearPOST| G el pp l semna seleccinadaarcaradGET|Mrcaun pcomopad (?id=X`)#Prámetros`idex````
GET/cntolr/PCtrller.php?ccon=dx&une=2026-05-11&s=2026-05-16```

i npasa ``yb,salmárit diponible.Modlo

`ol/Pgo.php`|Méodo| Desipción|
|--------|-------------|
| |Agruppormales-áb |||Totaporlasema ||`obeneTrbjSema($d,$lu$s)`|Detalledeaesdeunt|
|`exstePgoSemn($lunes,$s)`|Verificasiy xie pg paeseperí ||`generarPgoSman($,$)` |Transacción:creaago+Delle_Pg ||marcaromoPagdo($iPgo)` | UPDATEes ='pgdo' |
| `obtnrHistraPg()`|Litaosospgos onontos |

## Flujogenerón  pago

```
1.Amin slccion el selcto
2. Vist muestaresmeor trabajdor (clapsable)34→::() ├─V ├─
   │     ├─ BEGINTRANSACTION   │  ├─SUM(cntidd ×varUnirio ×numroPad) → $totl   │  ├─NSERT Pago (piodoInicio,priodoFi,total,estdo='pndinte'│    ├─ SELECT actividads confimdasdlperíodo
   │     ├─ INSERT (spshot)│    └─ COMMI(ROLLBACKsifll)
  └─ Rde calertade éxo/error5Admnvida el paísico y hce cic en "VaidrPago"
6. GET PagoConter::mrarPagado?id=X
   └─ UPDATE Pago SET estado = 'pagado'
``

##Cálculod semaa

MySQL clcula llunes cada smana cn:DATE_SUB(fh, TVAL(DAYFWEEK) + 5) % 7 DAY) AS lus
```

`DAYOFWEEK` en MySQL: 1=Dmigo2=Luns, ..., 7=Sábad.

## Estas de u pago

| Estado | Descrpón|
|--------|-------------|
| `ndente` | Genera pero ocnfirmdcomo nreg ||`pagado`| Cofirmadocomo pgrabajador |##Snapshot d des

Algeerreag,``guaruna op e````y `en eentde l enerciónsto garatizaqu eocmbesi lstifiés.

##Visa
views/dshbad/pags` — vibles nyads
php$semanas  //semanasdpnbes actividadesconmada$             //hsoil deags geneados$lunsAtul          //smslcnada (lues)$sbdoAcul          //snslcada(áb)
$reumSmaa         /rry eabajrcotoals
$dtlesPrTrabjdo //ary[idTabajdo]=>ctivddesdetallad
$yGeneao             // boolsiyxspg pasaa
$tiul                 //"Gstio e Pagos"
```

La vsainye:
- Seectrean (ubmitautomátcolcambir)
- Reum por tabajr(ardeócolapsabl)
- Tollaeanscd-Botó"GenerrPo" (ocult i ya fue)
- Hitorial depgos cofiltropo fha y esdo
-Botón"VlrPag" paa rcrcomoad