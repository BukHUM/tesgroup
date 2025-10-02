<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="DocA5_Default" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title></title>
    <style>
       
        h2              { padding:0; margin:15px 0; }
        .body           { width:1800px;height:1200px;border:solid 1px #f1f1f1; padding:15px; padding-top:1px; font-size:24pt; font-family:sans-serif; overflow:hidden; }
        .left           { text-align:left; }
        .right          { text-align:right; }
        .center         { text-align:center; }
    
        .spn_hospt      { display:inline-block; width:650px; border-bottom:dotted 2px black; }
        .spn_11         { display:inline-block; width:250px; border-bottom:dotted 2px black; }
        .spn_1          { display:inline-block; width:250px; border-bottom:dotted 2px black; }
        .spn_2          { display:inline-block; width:650px; border-bottom:dotted 2px black; }
        .spn_3          { display:inline-block; width:380px; border-bottom:dotted 2px black; }
        .spn_33         { display:inline-block; width:300px; border-bottom:dotted 2px black; }
        
        .f_left         { float:left; }
        .f_right        { float:right; }
        .dv_padd        { padding-bottom: 10px; }
        .dv_padd1       { padding-left:150px; }
        .clear          { clear:both; }

        table           { border-collapse:collapse; width:100%; font-size:20pt; }
        th              {  }
        th,td           { text-align:center; border:solid 2px black; }
        td              { height:30px; font-size:20pt;  } 

        table .w1       { width:100px; }
        table .w2       { width:300px; }
        table .w3       { width:300px; }
        table .w4       { width:400px; }
        table .w5       { width:auto; }

        .powerby        { font-size:7pt; padding-top:50px; }

        .f1             { font-size:30pt; font-weight:bolder; } 
        .f2             { font-weight:bolder; } 

        .spn-box        { display:inline-block; padding:8px; border:solid 2px; } 
        p               { padding: 10px 0px; } 
        a               { color:black; text-decoration: none; } 
    </style>

</head>
<body style="display:none;">


<div class="body">
<h2 class="center">
    โครงการบริหารจัดการมูลฝอยติดเชื้อ
</h2>
<div class="dv_padd">
    ใบตรวจรับน้ำหนักมูลฝอยติดเชื้อโรงพยาบาล<span class="spn_hospt left">&nbsp;</span>
</div>

    <div style="margin-top:-60px;">
        <div class="right dv_padd">วันที่ปฏิบัตงาน<span class="spn_1 center">&nbsp;</span></div>
        <div class="right dv_padd">เลขทะเบียนรถ<span class="spn_1 center">&nbsp;</span></div>
    </div>

    <div style="display:none;">
    <%--<div style="">--%>
        <div style="margin-top:-35px; font-size:16pt;font-weight:bold;">
            <div class="dv_padd">เจ้าหน้าที่บริษัทฯ ผู้รับผิดชอบ</div>
            <div class="dv_padd">
                <div class="dv_padd dv_padd1">1)<span class="spn_2">&nbsp;</span>&nbsp;&nbsp;&nbsp;4)<span class="spn_2">&nbsp;</span></div>
                <div class="dv_padd dv_padd1">2)<span class="spn_2">&nbsp;</span>&nbsp;&nbsp;&nbsp;5)<span class="spn_2">&nbsp;</span></div>
                <div class="dv_padd dv_padd1">3)<span class="spn_2">&nbsp;</span>&nbsp;&nbsp;&nbsp;6)<span class="spn_2">&nbsp;</span></div>
            </div>
        </div>

        <div class="dv_padd">ทางบริษัทฯได้รับมอบมูลฝอยติดเชื้อตามสัญญาจ้างเลขที่<span class="spn_2 center">&nbsp;</span>&nbsp;ลงวันที่<span class="spn_33">&nbsp;</span></div>
        <div class="dv_padd" style="font-size:18pt;">จากโรงพยาบาลไว้เป็นที่เรียบร้อยแล้ว ดังนี้</div>
        <div style="text-align:right;margin-top:-40px;margin-bottom:20px;font-size:18pt;">
            เวลาเข้าโรงพยาบาล<span class="spn_11 center">&nbsp;</span>น.&nbsp;&nbsp;&nbsp;เวลาออกจากโรงพยาบาล<span class="spn_11 center">&nbsp;</span>น.
        </div>
    </div>


<div class="dv_padd">
<table>
    <tbody><tr>
        <th class="w1">จำนวนถัง</th>
        <th class="w2">น้ำหนักมูลฝอยติดเชื้อ<br>รวมถัง(กิโลกรัม)</th>
        <th class="w3">น้ำหนักถัง<br>(กิโลกรัม)</th>
        <th class="w4">คงเหลือน้ำหนัก<br>มูลฝอยติดเชื้อสุทธิ(กิโลกรัม)</th>
        <th class="">หมายเหตุ</th>
    </tr>
    
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>

        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>

        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>        
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>        
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>        
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>        
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>        
        
        <tr>
        <td class="w1">&nbsp;</td>
        <td class="w2 f2">&nbsp;</td>
        <td class="w3 f2">&nbsp;</td>
        <td class="w4 f2">&nbsp;</td>
        <td class="">&nbsp;</td>
        </tr>        
        
</tbody></table>
</div>

    

    <%--<div style="display:none;">--%>
    <div style="">
        <div class="dv_padd">คิดเป็นน้ำหนักมูลฝอยติดเชื้อสุทธิรวมทั้งสิ้น<span class="spn_2 center f1">&nbsp;</span>กิโลกรัม</div>
        <div>
            <div class="dv_padd f_left">เจ้าหน้าที่โรงพยาบาลที่ส่งมอบ<span class="spn_3 center">&nbsp;</span></div>
            <div class="dv_padd f_right">เจ้าหน้าที่บริษัทฯ ที่รับมอบ<span class="spn_3 center">&nbsp;</span></div>
            <div class="clear">&nbsp;</div>
        </div>
        <div style="margin-top:-30px;">
            <div class="dv_padd f_left">ลายเซ็นต์เจ้าหน้าที่โรงพยาบาลที่ส่งมอบ<span class="spn_3 center">&nbsp;</span></div>
            <div class="dv_padd f_right">ลายเซ็นต์เจ้าหน้าที่บริษัทฯ ที่รับมอบ<span class="spn_3 center">&nbsp;</span></div>
            <div class="clear">&nbsp;</div>
        </div>
    </div>



</div>



</body>
</html>
