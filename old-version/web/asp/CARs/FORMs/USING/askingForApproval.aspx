<%@ Page Language="VB" AutoEventWireup="false" CodeFile="askingForApproval.aspx.vb" Inherits="CARs_FORMs_USING_askingForApproval" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title></title>
    <style>
        html{
            background-color:#717171;
        }
        body{
            color:#717171;
            width:1100px;
            margin:50px auto;
            margin-bottom:250px;
            padding:15px;
            background-color:white;
        }
        input[type="text"]{
            padding:5px;
            border:none;
            /*border-bottom:solid 1px #ffc194;*/
            color:#717171;
            background-color:rgba(255, 106, 0, 0.1)
        }
        .spn1{
            display:inline-block;
            padding: 5px;
        }
        .width1{
            width:100px;
        }
        .width2{
            width:200px;
        }
        .width3{
            width:300px;
        }
        .width4{
            width:400px;
        }        
        .left{
            text-align:left;
        }
        .right{
            text-align:right;
        }
        .center{
            text-align:center;
        }
        .dvbox1{
            margin: 8px 0px;
        }
        .f-left{
            float:left;
        }
        .f-right{
            float:right;
        }
        .clear{
            clear:both;
        }
    </style>
</head>
<body>
    <form id="form1" runat="server">
                <div id="dvScroll" style="height:1500px;overflow:auto">
                    <%--<div style="height:1000px;">--%>
                        <div class="center1" style="border-bottom:solid 1px #cecece;">
                            <table>
                                <tr>
                                    <td style="padding-right:10px;padding-bottom:0px;"><img src="../../../imgs/HEAD_LEFT.png" /></td>
                                    <td style="width:80%;"><img src="../../../imgs/HEAD_CENTER.png" style="height:60px;" /></td>
                                    <td><img src="../../../imgs/HEAD_RIGHT.png" style="height:60px;"/></td>
                                </tr>
                            </table>
                            
                        </div>

                        <h1 class="center" style="font-family:AngsanaUPC;zoom:1;padding:0;margin:8px 0px;">บันทึกขออนุญาตใช้รถส่วนกลาง</h1>
                        
                        <div style="font-family:Tahoma;font-size:10pt;">

                            <div class="dvbox1">
                                <div class="f-right">
                                    <span class="spn1">วันที่:</span>
                                    <asp:TextBox ID="txtDOC_DATE" CssClass="width2" runat="server"></asp:TextBox>
                                </div>
                                <div class="clear"></div>
                            </div>

                            <div class="dvbox1">
                                <div class="">
                                    <span class="spn1">ชื่อผู้ขอใช้รถยนต์:</span>
                                    <asp:TextBox ID="txtREQ_NAME" CssClass="width4" runat="server"></asp:TextBox>
                                    <span class="spn1">ตำแหน่ง:</span>
                                    <asp:TextBox ID="txtDEPARTMENT" style="width:498px;" runat="server"></asp:TextBox>
                                </div>
                            </div>
                            <br />

                            <div style="border:solid 1px #e5e5e5; padding:1px;">
                                <div style="margin-top:-8px;"></div>
                                <div class="dvbox1">
                                    <div style="background-color:#0094ff;color:white;padding:5px 10px;">
                                        ขออนุญาตใช้รถ(ไปที่ไหน)
                                    </div>
                                    <table>
                                        <tr>
                                            <td style="width:155px;">ขออนุญาตใช้รถ(ไปที่ไหน)</td>
                                            <td style="width:420px;">1.<asp:TextBox ID="txtGOTO1" style="width:340px;" runat="server"></asp:TextBox></td>
                                            <td style="width:420px;">เพื่อ <asp:TextBox ID="txtGOTO1_FOR" style="width:340px;" runat="server"></asp:TextBox></td>
                                        </tr>
                                        <tr>
                                            <td style="width:155px;"></td>
                                            <td style="width:420px;">2.<asp:TextBox ID="txtGOTO2" style="width:340px;" runat="server"></asp:TextBox></td>
                                            <td style="width:420px;">เพื่อ <asp:TextBox ID="txtGOTO2_FOR" style="width:340px;" runat="server"></asp:TextBox></td>
                                        </tr>
                                        <tr>
                                            <td style="width:155px;"></td>
                                            <td style="width:420px;">3.<asp:TextBox ID="txtGOTO3" style="width:340px;" runat="server"></asp:TextBox></td>
                                            <td style="width:420px;">เพื่อ <asp:TextBox ID="txtGOTO3_FOR" style="width:340px;" runat="server"></asp:TextBox></td>
                                        </tr>
                                    </table>
                                </div>
                                <br />

                                <div class="dvbox1">
                                    <div class="">
                                        <div style="background-color:#0094ff;color:white;padding:5px 10px;">
                                            วันที่ต้องการใช้รถส่วนกลาง
                                        </div>
                                        <span class="spn1">ระหว่างวันที่:</span>
                                        <asp:TextBox ID="txtF_DATE" style="width:150px;" runat="server"></asp:TextBox>
                                        <span class="spn1">เวลา:</span>
                                        <asp:TextBox ID="txtF_TIME" style="width:150px;" runat="server"></asp:TextBox>

                                        <span class="spn1">ถิงวันที่:</span>
                                        <asp:TextBox ID="txtT_DATE" style="width:150px;" runat="server"></asp:TextBox>
                                        <span class="spn1">เวลา:</span>
                                        <asp:TextBox ID="txtT_TIME" style="width:150px;" runat="server"></asp:TextBox>

                                    </div>
                                </div>
                                <br />

                                <div class="dvbox1">
                                    <div class="">
                                        <div style="background-color:#0094ff;color:white;padding:5px 10px;">
                                            ผุ้โดยสาร
                                        </div>
                                        <table>
                                            <tr>
                                                <td style="width:420px;">1. <asp:TextBox ID="txtWITH_EMP1" style="width:320px;" runat="server"></asp:TextBox></td>
                                                <td style="width:420px;">2. <asp:TextBox ID="txtWITH_EMP2" style="width:320px;" runat="server"></asp:TextBox></td>
                                                <td style="width:420px;">3. <asp:TextBox ID="txtWITH_EMP3" style="width:320px;" runat="server"></asp:TextBox></td>
                                            </tr>
                                            <tr>
                                                <td style="width:420px;">4. <asp:TextBox ID="txtWITH_EMP4" style="width:320px;" runat="server"></asp:TextBox></td>
                                                <td style="width:420px;">5. <asp:TextBox ID="txtWITH_EMP5" style="width:320px;" runat="server"></asp:TextBox></td>
                                                <td style="width:420px;">6. <asp:TextBox ID="txtWITH_EMP6" style="width:320px;" runat="server"></asp:TextBox></td>
                                            </tr>
                                        </table>

                                    </div>
                                </div>
                                <br />

                                <div class="dvbox1">
                                    <div class="">
                                        <div style="background-color:#0094ff;color:white;padding:5px 10px;">
                                            ทางด่วน
                                        </div>
                                        <table>
                                            <tr>
                                                <td style="width:100px;">ขอใช้ทางด่วน</td>
                                                <td style="width:80px;"><asp:CheckBox ID="chkEXPRESS_WAY1" runat="server" /> ผ่าน</td>
                                                <td style="width:80px;"><asp:CheckBox ID="chkEXPRESS_WAY2" runat="server" /> ไม่ผ่าน</td>
                                            </tr>
                                        </table>
                                        <div>
                                            &nbsp;รายละเอียดการเดินทาง
                                        </div>
                                        <table>
                                            <tr>
                                                <td style="width:185px;"><asp:CheckBox ID="chkTRANS_OPT1" runat="server" /> ใช้พนักงานขับรถ</td>
                                                <td style="width:280px;"><asp:CheckBox ID="chkTRANS_OPT2" runat="server" /> ส่งเที่ยวเดียว</td>
                                                <td style="width:220px;border-bottom:solid 1px #bebebe;margin:0px 5px;" class="center">
                                                    <asp:Label ID="lblREQ_NAME" runat="server"></asp:Label>
                                                </td>
                                                <td style="width:25px;"></td>
                                                <td style="width:220px;border-bottom:solid 1px #bebebe;margin:0px 5px;" class="center">
                                                    <asp:Label ID="lblHEAD_APPR_NAME" runat="server"></asp:Label>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width:185px;"><asp:CheckBox ID="chkTRANS_OPT3" runat="server" /> รอรับกลับ</td>
                                                <td style="width:280px;"></td>
                                                <td style="width:220px;" class="center">ผู้ขออนุญาต</td>
                                                <td style="width:25px;"></td>
                                                <td style="width:220px;" class="center">หัวหน้า/ผจก. ส่วน/ฝ่าย</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                                <br />
                            </div>

                            <br />


                            <asp:Panel ID="Panel1" runat="server" Enabled="false" style="border:solid 1px #e5e5e5; padding:1px;">
                                <div style="margin-top:-8px;"></div>
                                <div class="dvbox1">
                                    <div class="">
                                        <div style="background-color:#00c81a;color:white;padding:8px 10px;text-align:center;font-size:14pt;">
                                            สำหรับส่วนบุคคลและธุรการ
                                        </div>
                                        <table>
                                            <tr>
                                                <td style="width:200px;"><asp:CheckBox ID="chkHR_RESP1" runat="server" /> ดำเนินการจองรถเรียบร้อยแล้ว</td>
                                                <td style="width:380px; text-align:right">ใช้รถยนต์หมายเลขทะเบียน: &nbsp;&nbsp;&nbsp;</td>
                                                <td style="width:120px;"><asp:CheckBox ID="chkCAR_NO1" runat="server" /> 6 กฒ 8485</td>
                                                <td style="width:120px;"><asp:CheckBox ID="chkCAR_NO2" runat="server" /> 1 ฒว 9398</td>
                                                <td style="width:120px;"><asp:CheckBox ID="chkCAR_NO3" runat="server" /> 9 กอ 3781</td>
                                            </tr>
                                            <tr>
                                                <td colspan="5" style="width:440px;color:#ff2525;"><asp:CheckBox ID="chkHR_RESP2" runat="server" /> ไม่สารมารถจองรถให้ได้เนื่องจากมีผู้จองก่อนหน้านี้แล้ว</td>
                                            </tr>
                                            <tr>
                                                <td colspan="5" style="width:800px;color:#ff2525;">
                                                    <asp:CheckBox ID="chkHR_RESP3" runat="server" /> จองไม่ได้เพราะ
                                                    &nbsp;&nbsp;&nbsp;
                                                    <asp:TextBox ID="txtHR_NOTE" style="width:780px;" runat="server"></asp:TextBox>
                                                </td>
                                            </tr>
                                        </table>
                                        <br /><br /><br />
                                        <table style="width:80%;margin:0 auto;">
                                            <tr>
                                                <td style="border-bottom:solid 1px #bebebe; width:250px;" class="center">
                                                    <asp:Label ID="lblHR_NAME" runat="server"></asp:Label>
                                                </td>
                                                <td style="border:none; width:50px;"></td>
                                                <td style="border-bottom:solid 1px #bebebe; width:250px;" class="center">
                                                    <asp:TextBox ID="txtHR_DATETIME" runat="server" CssClass="width2"></asp:TextBox>
                                                </td>
                                                <td style="border:none; width:50px;"></td>
                                                <td style="border-bottom:solid 1px #bebebe; width:250px;" class="center">
                                                    <asp:Label ID="lblHR_HEAD_APPR_NAME" runat="server"></asp:Label>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="center">เจ้าหน้าที่ส่วนบุคคลและธุรการ</td>
                                                <td></td>
                                                <td class="center">วันที่รับจอง / เวลา</td>
                                                <td></td>
                                                <td class="center">หัวหน้าฝ่ายสนับสนุน</td>
                                            </tr>
                                        </table>
                                        <br />
                                        <div style="border-top:solid 1px #e5e5e5; padding:8px; padding-bottom:0px;">
                                            วันที่ให้กุญแจรถ: <asp:TextBox ID="txtKEY_TO_DATE" style="width:100px;" runat="server"></asp:TextBox>
                                            เวลา: <asp:TextBox ID="txtKEY_TO_TIME" style="width:100px;" runat="server"></asp:TextBox>
                                            ผู้รับกุญแจรถ: <asp:TextBox ID="txtKEY_TO_EMP_NAME" style="width:300px;" runat="server"></asp:TextBox>
                                        </div>
                                    </div>
                                </div>
                            </asp:Panel>

                            <br />

                            <asp:Panel ID="Panel2" runat="server" Enabled="false" style="border:solid 1px #e5e5e5; padding:1px;">
                                <div style="background-color:rgb(255, 180, 0);color:white;padding:8px 10px;text-align:center;font-size:14pt;">
                                    วันที่ใช้รถ/สำหรับพนักงานขับรถยนต์/หรือผุ้ใช้รถยนต์
                                </div>
                                <div class="dvbox1">
                                    &nbsp;วันที่: <asp:TextBox ID="txtUSE_DATE" style="width:100px;" runat="server"></asp:TextBox>
                                </div>
                                <table class="tbl1">
                                    <tr>
                                        <th rowspan="2" class="th">เวลา</th>
                                        <th colspan="2" class="th">ต้นทาง</th>
                                        <th colspan="2" class="th">ปลายทาง</th>
                                        <th rowspan="2" class="th">เติมน้ำมัน <br />บาท</th>
                                    </tr>
                                    <tr>
                                        <th class="th">สถานที่</th>
                                        <th class="th">เลขไมล์</th>
                                        <th class="th">สถานที่</th>
                                        <th class="th">เลขไมล์</th>
                                    </tr>
                                    <tr>
                                        <td class="td"><asp:TextBox ID="txtUSE_TIME1" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtSOURCE_NAME1" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtSOURCE_MILE1" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtDESTINATION_NAME1" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtDESTINATION_MILE1" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtOIL_ADD1" style="" runat="server"></asp:TextBox></td>
                                    </tr>
                                    <tr>
                                        <td class="td"><asp:TextBox ID="txtUSE_TIME2" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtSOURCE_NAME2" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtSOURCE_MILE2" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtDESTINATION_NAME2" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtDESTINATION_MILE2" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtOIL_ADD2" style="" runat="server"></asp:TextBox></td>
                                    </tr>
<%--                                    <tr>
                                        <td class="td"><asp:TextBox ID="txtUSE_TIME3" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtSOURCE_NAME3" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtSOURCE_MILE3" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtDESTINATION_NAME3" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtDESTINATION_MILE3" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtOIL_ADD3" style="" runat="server"></asp:TextBox></td>
                                    </tr>
                                    <tr>
                                        <td class="td"><asp:TextBox ID="txtUSE_TIME4" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtSOURCE_NAME4" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtSOURCE_MILE4" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtDESTINATION_NAME4" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtDESTINATION_MILE4" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtOIL_ADD4" style="" runat="server"></asp:TextBox></td>
                                    </tr>
                                    <tr>
                                        <td class="td"><asp:TextBox ID="txtUSE_TIME5" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtSOURCE_NAME5" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtSOURCE_MILE5" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtDESTINATION_NAME5" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtDESTINATION_MILE5" style="" runat="server"></asp:TextBox></td>
                                        <td class="td"><asp:TextBox ID="txtOIL_ADD5" style="" runat="server"></asp:TextBox></td>
                                    </tr>--%>

                                </table>
                                <style>
                                    table{
                                        border-collapse:collapse;
                                    }
                                    .tbl1{
                                        width:calc(100% - 4px);
                                        margin:0 auto;
                                        margin-bottom:3px;
                                    }
                                    .th{
                                        background-color:#e5e5e5;
                                        text-align:center;
                                        border:solid 1px #c3c3c3;
                                    }
                                    .td{
                                        text-align:center;
                                        border:solid 1px #dedede;
                                    }
                                    .tbl1 input[type="text"]{
                                        width:167px;
                                    }
                                </style>
                                <div style="border-top:solid 1px #e5e5e5; padding:8px;">
                                    วันที่ให้กุญแจรถ: <asp:TextBox ID="txtKEY_RETURN_DATE" style="width:100px;" runat="server"></asp:TextBox>
                                    เวลา: <asp:TextBox ID="txtKEY_RETURN_TIME" style="width:100px;" runat="server"></asp:TextBox>
                                    ผู้รับกุญแจรถ: <asp:TextBox ID="txtKEY_RETURN_EMP_NAME" style="width:300px;" runat="server"></asp:TextBox>
                                </div>
                            </asp:Panel>

                            <br />

                            <table>
                                <tr>
                                    <td>หมายเหตุ        รขอใช้รถ จะต้องแจ้งล่วงหน้าอย่างน้อย 2-3 วัน เพื่อแพลนตารางใช้รถส่วนกลาง</td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td>2. หากมีการขอใช้รถส่วนกลางแล้วมีผู้ขอใช้รถก่อนหน้านี้แล้ว แต่เป็นกรณีเร่งด่วนจะต้องใช้รถให้ประสานงานกับผู้ขอใช้รถก่อนหน้าและต่อรองกัน</td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td>3. หากต้องใช้รถส่วนกลางแต่รถไม่ว่างและเป็นกรณีเร่งด่วนให้ขออนุมัติใช้งบประมาณก่อนที่จะมีการเดินทางหรือว่าจ้างบุคคลภายนอก</td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td>4. หากมีการว่าจ้างบุคคลภายนอกทันที ก่อนมาขอใช้รถส่วนกลางและวันนั้นรถส่วนกลางว่าง ผู้ว่าจ้างต้องรับผิดชอบค่าใช้จ่ายเอง</td>
                                </tr>
                            </table>







                        </div>

                    </div>
                <%--</div>--%>
                <asp:LinkButton ID="LinkButton1" runat="server">LinkButton</asp:LinkButton>




    <asp:HiddenField ID="hidScroll" runat="server" />
    <script type="text/javascript">
        var hdnScroll = document.getElementById("hidScroll");
        var bigDiv = document.getElementById('dvScroll');
        bigDiv.onscroll = function () {
            hdnScroll.value = bigDiv.scrollTop;
        }
        window.onload = function () {
            bigDiv.scrollTop = hdnScroll.value;
        }
    </script> 




    </form>


</body>
</html>
