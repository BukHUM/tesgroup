<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default2.aspx.vb" Inherits="DocA5_Default2" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title></title>

    <style>
        html,body{
            width: 1057px;
            /*height:800px;*/
        }
        #btnExport{
            position:absolute;
        }


        h2 {
            padding: 0;
            margin: 15px 0;
        }

        .body {
            width: 1024px;
            border: solid 1px #e0e0e0;
            padding: 15px;
            padding-top: 1px;
            font-size: 10pt;
            font-family: sans-serif;
            zoom:1;
        }

        .hide{
            display:none;
        }

        .left {
            text-align: left;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .spn_hospt {
            display: inline-block;
            width: 350px;
            border-bottom: dotted 1px black;
        }

        .spn_1 {
            display: inline-block;
            width: 150px;
            border-bottom: dotted 1px black;
        }

        .spn_2 {
            display: inline-block;
            width: 400px;
            border-bottom: dotted 1px black;
        }

        .spn_3 {
            display: inline-block;
            width: 200px;
            border-bottom: dotted 1px black;
        }

        .f_left {
            float: left;
        }

        .f_right {
            float: right;
        }

        .dv_padd {
            padding-bottom: 10px;
        }

        .dv_padd1 {
            padding-left: 100px;
        }

        .clear {
            clear: both;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 10pt;
            font-family: sans-serif;
        }

        th {
        }

        th, td {
            text-align: center;
            border: solid 1px black;
        }

        td {
            height: 30px;
            font-size: 12pt;
        }

        table .w1 {
            width: 60px;
        }

        table .w2 {
            width: 250px;
        }

        table .w3 {
            width: 180px;
        }

        table .w4 {
            width: 250px;
        }

        table .w5 {
            width: auto;
        }

        .powerby {
            font-size: 7pt;
            padding-top: 50px;
        }

        .f1 {
            font-size: 14pt;
            font-weight: bolder;
        }

        .spn-box {
            display: inline-block;
            padding: 8px;
            border: solid 1px;
        }

        p {
            padding: 10px 0px;
        }

        a {
            color: black;
            text-decoration: none;
        }
    </style>

    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/1.8.3/jquery.min.js" ></script>
    <script type="text/javascript" src="https://github.com/niklasvh/html2canvas/releases/download/v1.0.0-alpha.8/html2canvas.min.js"></script>

    <script type="text/javascript">
        function ConvertToImage(btnExport) {
            html2canvas($("#dvTable")[0]).then(function (canvas) {
                var base64 = canvas.toDataURL();
                $("[id*=hfImageData]").val(base64);
                __doPostBack(btnExport.name, "");
            });
            
            return false;
        }



        var load_ = true;
        function fnExport() {
            setTimeout(function () {
                alert(123);
                if (load_ == true) {document.getElementById('btnExport').click();}
            }, 2000)
        }


    </script>

</head>
<body>
    <form id="form1" runat="server">
        <%--<asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>--%>
<%--        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>--%>

        <div id="dvTable">
            <asp:Panel ID="wordcloud2" runat="server">

                <div class="body" style="background-color:#ffffff; padding-top:20px;padding-bottom:45px; height:650px; margin-bottom:35px;">
                    <div style="text-align:right;margin-bottom:20px;">
                        <span>เลขที่</span>
                        <span style="display:inline-block;width:80px;"><asp:Label ID="lblDOC_NO" runat="server" Text="00000001"></asp:Label></span>
                    </div>

                    <h2 class="center"><asp:Label ID="lblDOC_NAME" runat="server" Text="เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.01/1 ต้นฉบับสำหรับโรงพยาบาล(สีฟ้า)"></asp:Label></h2>
                    <div style="padding:10px;" class="center"><b>ชื่อเอกชน/ผู้เก็บขน ที่อยู่ ห้างหุ้นส่วนจำกัด ไทยเอ็นไวรอนเม้นท์ ซีสเท็มส์ โทรศัพท์ 02-817-5950-2</b></div>
                    <p>
                        ลักษณะพาหนะที่ใช้&nbsp;&nbsp;&nbsp;
                        <i class="fa fa-check-square"></i>&nbsp;&nbsp;1.&nbsp;&nbsp;ปรับอุณหภูมิ 10  ํC หรือต่ำกว่าได้<span style="display:inline-block;width:350px;"></span>
                        <i class="fa fa-square"></i>&nbsp;&nbsp;2.&nbsp;&nbsp;อื่นๆ ระบุ
                    </p>
                    <div>
                        เลขทะเบียน <span style="display:inline-block;width:210px;border-bottom:dotted 1px"><asp:Label ID="lblCAR_NO" runat="server" Text="50-9562"></asp:Label></span>
                        ชื่อคนขับรถ <span style="display:inline-block;width:350px;border-bottom:dotted 1px"><asp:Label ID="lblDRIVER_NAME" runat="server" Text="นายอภิเดช บุญเชิด"></asp:Label></span>
                        โทรศัพท์ <span style="display:inline-block;width:250px;border-bottom:dotted 1px"><asp:Label ID="lblDRIVER_PHONE" runat="server" Text="088-001-0002"></asp:Label></span>
                    </div>
                    <p>
                        ชื่อพนักงานเก็บขน <span style="display:inline-block;width:350px;border-bottom:dotted 1px"><asp:Label ID="lblWORKERS" runat="server" Text="นายสมศักดิ์  อนุสี นายสงกรานต์ เวรวรณ์ "></asp:Label></span>
                        โทรศัพท์ <span style="display:inline-block;width:250px;border-bottom:dotted 1px"></span>
                    </p>
                    <p>
                        <b style="font-size:12pt;">คำรับรองของผู้ก่อกำเนิด : </b> ข้าพเจ้าขอรับรองว่าได้ส่งมอบมูลฝอยติดเชื้อตามที่ระบุข้างต้นแล้ว คัดแยกประเภท บรรจุ ติดป้าย และฉลากอย่างเหมาะสมตามข้อกำหนดของกฏหมาย
                    </p>

                    <table>
                        <tbody>
                            <tr>
                                <th>ว.ด.ป.</th>
                                <th>ชื่อ/ที่อยู่ แหล่งกำเนิด<br>มูลฝอยติดเชื้อ</th>
                                <th>เวลาเข้า<br>เก็บ</th>
                                <th>เวลาออก</th>
                                <th>ปริมาณมูลฝอย<br>(กก.)</th>
                                <th>ชื่อจนพ.รพ.<br>ผู้ส่งมอบมูลฝอย(ตัวบรรจง)</th>
                                <th>ลายเซ็นต์</th>
                            </tr>
                            <tr>
                                <td style="height:35px;"><asp:Label ID="lblDOC_DATE" runat="server" Text="03/07/2020"></asp:Label></td>
                                <td><asp:Label ID="lblHOS_NAME" runat="server" Text="โรงพยาบาลพระนารายณ์มหาราช (สอ.)"></asp:Label></td>
                                <td style="width:100px;"><asp:Label ID="lblTIME_IN" runat="server" Text="06:00:00"></asp:Label></td>
                                <td style="width:100px;"><asp:Label ID="lblTIME_OUT" runat="server" Text="06:00:00"></asp:Label></td>
                                <td><asp:Label ID="lblWEIGHT" runat="server" Text="139.00"></asp:Label></td>
                                <td>
                                    <%--<asp:Image ID="imgHOS_NAME" runat="server" width="150" style="position:absolute;margin-top:-35px;margin-left:-70px;" src="data:image/png;base64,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" alt="" />--%>
                                    <asp:Label ID="lblHOS_EMP_NAME" runat="server" Text="Label"></asp:Label></td>
                                <td><%--<asp:Image ID="imgHOS_SIGN" runat="server" width="150" style="position:absolute;margin-top:-35px;margin-left:-70px;" src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAcIAAADICAYAAAB79OGXAAAgAElEQVR4Xu2dCfRESVXeMaCgAsoSQdaWVWACQhhZotAGFBhmRlmismkbdkFBdgOYlkOIyqKAQhBI/sMigiCrLIKxhyhLGDAsQWRtREHAAQTZhMR8P+YVXCq9vL3fe/3dc+7p97prufXV67qvqu699S3nMxkBI2AE2kVgqeL+Y1HkC/T5U+0W79KMQLsIfEu7xbk0I2AEjMD53iUMrlXg8CP6XBkTIzBkBKwIh9w7ls0IjA+BfyeRmQVCbxVff3xNsMTHhoAV4bH1uNtrBLpF4A0q/kZFFffU5+92W51LNwLNEbAibI6hSzACRuA8BO4gfrb4/OI3i29oYIzAGBCwIhxDL1lGIzAOBP5UYs4LUc/S52IcYlvKY0fAivDYnwC33wi0g8Cdi9kgpX1WfBXxJ9sp2qUYgW4RsCLsFl+XbgSOBYE4G1yp0ViLmozAKBCwIhxFN1lIIzBoBOaSDkWY6C66eM6gJbZwRiAgYEXox8EIGIGmCLxUBZxZFPIefV6jaYHObwT6RMCKsE+0XZcRmB4CuErgMpHoV3WxnF4z3aIpI2BFOOXedduMQPcIoPRSODVqI6LMu7uv1jUYgfYQsCJsD0uXZASODYELFrPB6xUN/wN9/uSxgeD2jh8BK8Lx96FbYAQOhUAMp4YMKEGUockIjAoBK8JRdZeFNQKDQoCYoihD6KPiyw5KOgtjBEoiYEVYEignMwJG4JsQuLvuYhxRG8n4ARktAlaEo+06C24EDorAC1X77YIEV9X1+w8qkSs3AjURsCKsCZyzGYEjRuBfq+3nhPa/Rte3PGI83PSRI2BFOPIOtPhG4AAIPE113iPUayOZA3SCq2wPASvC9rB0SUbgGBC4uBp5btZQjyPH0PMTbqMf4Al3rptmBDpA4N+rzGeGch+n6wd3UI+LNAK9IWBF2BvUrsgITAKB6DJBg7wsOoluPe5GWBEed/+79UagCgIXUeJ3ia9QZPqUPrEW5dNkBEaLgBXhaLvOghuB3hF4gGp8fKj1RNc/V1KKf6l0HNT7veKPlczjZEagFwSsCHuB2ZUYgUkg8N/UikVoyQN1/YQdLXtiofiuqU+CcSda6+L54odNAhU3YvQIWBGOvgvdACPQCwIXVi2fCzX9ta5PKb7jKKZbiE8vfsfPsAy9XYmeIo4Rasrkcxoj0CoCVoStwunCjMBkEZirZfEU+pXuzxbfV3yJhq2mLGaPL2lYjrMbgVoIWBHWgs2ZjMDRIfBravFDQ6vfp2sMZfbRF5Tg78SvF58lZp+R2eO3bchoC9R9aPr3ThCwIuwEVhdqBCaHANaicZ9vUwMxhlmJWe68mvi9xf2mtEt9eVPxPPvRynByj87wG2RFOPw+soRGYAgIsCyaKy3kerP4pQXXOZkehRhPuEeR/sgQGmwZjgcBK8Lj6Wu31Ag0QWCTImxLaeXK0CfdN+kp562MgBVhZcicwQgcJQL5afRtnj94JSHKHmQ65BeATxO/6iiRdqN7R8CKsHfIXaERGC0CGLkwe0NBParlVtxB5eGneMGiXBz1T1quw8UZgY0IWBH6wTAC/SNwK1V5dfFK/L/6r36wNUaHfSvCwXbT9ASzIpxen7pFw0YgLjG+TaLeWPzlYYvcm3TRReMM1fqK3mp2RUeNgBXhUXe/G98zAnPV92zx5UK9zAxxMzCdtzS6KIDAVaOOFapxNAKVEbAirAyZMxiB2gjklpcrlWRXgW/A+c8BWXABH5MR6BwBK8LOIXYFRuBrCBCP8w0ZFt+n+7Xx+RoCnE7xYfG3i79UfBoaI9ALAlaEvcDsSozA+X5HGPx8wKFN94MpwIsi/ETRkA/q88pTaJTbMA4ErAjH0U+WcvwIPEtNuEtoxo/q+nXjb1ZrLeDEinOK0tb6ZLZsMgK9IGBF2AvMrsQIfC0M2ZkBB//3vvmhWOo2hVp7q66v72fGCPSFgP+MfSHteo4dgc8KgIsEEC6j6zIntXOoLXSumP2z7y7uPxPK4jrejxHre0jopxWCf1Sflx1jIyzzOBGwIhxnv1nq8SEQLSKRftd/7076/QbiX6jRzLXywDjqr8Qcfsv90OkFEjCFWPOMcOi9NTH5rAgn1qFuzmAR+JAkmxXSoZg27YHdTN/fW3y7lluRlCKKkSXaIVJ8UUBOu5UMsZcmKpMV4UQ71s0aHAJxxvNxSXfpICHWpLcWE2i6a/q8Kvgz8cPEQwrvFhWhw6t1/RS4/G9CwIrQD4QR6AeBpaqJ5+79cKGQ2Bdjf2wTMTPiSCKI/UUU6Eyc9gPTfmHKy2+Jr7inWW/R7w8RU8ehKVqMIosV4aF75MjqtyI8sg53cw+GQO5Q/ylJ8gHxqZlEGIq8Ufwr4qYhxuYq4ycK3qQYf1m/Ed/z0LSUAPElwVFlDt0jR1a/FeGRdfiRNxfFwOyD8+9eI35Zz3j8puq7/446H6/fHtSRTDOVey/xfcQXLur43/o8paP6qhRLcG2WhiGWa69bJbPTGoGmCFgRNkXQ+ceAAArwlmKWIC9WCHwIy0SUEYGlkSfSSjcsB657AHNRyJCqAo9Du16g/K5TCISV6w/0gIOrMAJfR8CK0A/DVBHghAeWIzFEyRUPbT7kbOi1qp9Z6RfFTym4r37IFSGO67wUHJKioQzLwhxNZTICvSFgRdgb1K6oRwR+SXVhCBItM2P1DLZ/LF72KNOQqoqK52wJNj+gcETbiS4d99T97x5QHld9hAhYER5hp0+4yVdT27DC3DawY4GZeMIw7G3a+5TiKkUqAl1fam+O7hI8T0X/dCj+x3Xd995td61zyaNAwIpwFN1kIUsgcCulYZlxtiEtJz1gHMNM0HTeTDhZaa51fagA15w48X7xRYtOOcS+rZ8HI7AzzJPhMQJjQYCBnZMd2HeL5KOONvfgQl9jtJPoUKfBR4WMLO6vsfzjJianZ4QT69AjbA6D6SPE5w9tZ4/pqeIhRU4ZUtfkipAZ4bpnATFmeo/4O0O9GMl41t5zR7i63YF/jY8RGDoCmNn/RSbkUJzEh4zdXML9aSHgoaw0CbBN2LlEBA9gZmoyAr0j4Blh75C7whYRWKqsGJHkD3V/N/GnW6xjikVhVfuEomEc73TJAzQSg5gzQr1Y8d7iAHK4SiPgPUI/A6NGID/ayKG5ynUnShBlmKjvF+I83Bxy3Eb8knLiO5URaBeBvv8A7Urv0o4dAR/dU+8JWCpbnEn3PQ7kLzAflDyEvjt0hJt6aDrX6BHo+w8wesDcgMEgMJckaZ8LoVZin2FXrnvADfwS9TkO/JUqxd8z0t1184xyojuVEWgfgT7/AO1L7xKPGQGcsHHGTkQsUXwFTfsReJeSJMMULGyJ5tIHLVRJdNugziEdB9UHBq5jgAhYEQ6wUyxSKQRerVTRuOISuudoI9N+BM5REpYioRMxAb+7Js5O/JA4nqH4Fd3fVGyXia7Rd/k7EbAi9AMyRgSISELQbD4T+Vku15OzQiGl1H0dgoshDOHTImGw81vlxHYqI9AdAh48usPWJXeHwFJFR2OPle69P1gO70cr2cND0j4sbTmDkbMYI52lm0U5kZ3KCHSLgBVht/i69G4QYJ8pDqJ9zWq6aU2/pf6OquNoKujz4nRIb1dSzFQwQQ/ikignXvyE2FaiXaHucishYEVYCS4nHggCuSLE2IMoJcw6GHifKLZP2ubOiopwpSRdzqRRflioxoN2/6G4Xw/kWbIYRsAO9X4GRonAvBhgk/AMqgRsThaJ3B/qRIWhA8oxVfcohOz6tIcT1fOzARArwaE/HUcqn2eER9rxE2j2Z9WGi4R2MOCy75ToEIGkxwBrdJ3o8oUh3xdECS7EnqmP4Sk5MhmtCI+swyfUXKwN7xfaw+yDgTaRLRL//86e66s+ghDk9SCJQ6hN6M83taZYEU6tR4+rPW9Sc28QmkzUkqsX9xzBdN3jgmNna39Qv75IzPFHie6si+e2jNFM5eXGMSxbL1uux8UZgdYQsCJsDUoXdAAE5qozznByES6mL2yZeJ4B0dvF6SR4cFqJ2zaUwTjmxWL6JZHdJA7wx3CV1RCwIqyGl1MPDwFmGtGnMEr44EJRYhTC+XdfFHMY7HeI31EkXBSfa30mHl4r60s0KzDgMxE4YMn53vrFbsyZL1fjJjFvuQ4XZwRaR8CKsHVIXeABEGBQJ3Bz8o9rIgLK8FvFhP9iNrMquEmZh8q7aYaGLA8RP7ZloRYqL8YRZQaKryB4mozAoBGwIhx091i4CgjMlRbGWvG7KuQrkxRlSHDqGOS7TL5Dp9kU1uylhYJqW7Y4G8RClL5gn9ZkBAaPgBXh4LtokgIySLKc+ZPiT7bcQsrO9w1RZBCxSb9HfCFxdL0oK8IrlZDl1neXzXDAdCeqO/rwJVG62jcFd+pkFsrLCNcmIzAKBKwIR9FNkxISK0+sPRN18QxiIJNmhcyKMN3PaaYv1mJOYThXzD1LrORlIL/ODtT/QL/BnIDxuQH2zlIybdo3dSi6AXaWRTo8Al0MQodvlSVoAwEUwxXFGDy0Sb+uwtijStTF4ByXBFFsONfXsR7lANk7ik8Tn7oBBJThY8RDWQJkNsY+HXtzOdl6s82n2GVNCgErwkl1Z2uNYWaELxjUpuXfmSqPPapEHKV0SmtSf6OgPKpJG8r2CSoeJ/2caANLvIdeLp1LBpTgbIOMGK7we52XgQ66x0UagWEhYEU4rP4YijSLYlBN8rQVriwGfKZsTknvQoFERU49bRmI3EFlscyKK0aklW5QtusDdCBtZRl00ywQcT5cKMFDyHYAOFylEaiOgBVhdcyOIQdLbJ8ODW0rXNk/hzJ/Q9cP7RDMuE9INW0pc8pCEaJ8UOSJ3qmLazdoz1J5by/GvxH/vk+IV+JtLwooPoxhtilARLH1ZoMOcdbjQWDqijBF2sf0naN6TOURiPts7IE1DVc2VxnRmpOoJgz0XdFJoShS+RzNxJJpW4Qy5BSHm4cC2TNkmbQO/a0yXWZDRqxqwel1Yl5OUL63E+9bUmZJeyFe1xHGeYzAMSEwZUXI2XRx4LuK7j9wTJ3bsK0MotFBuumM6poqj/20RF0ti6bymSkR7isRCoE2tEmnF3VcIBT6eF0/qEYlL1OeM2rky7MwC7T7QgtAuojjQWCqivBW6kJ8vhJ1fe7aFJ+YfHm06YyKOJcfExPe7Avi7xVzlFJXlMtPPfcRP6XlCnG/+BNxctf4qK5R+iikKkQw7BuJeUHAWpX9yCpEfb9VsI1iqiDntEePwBQVIUtWnFYeiRMJ2o6reAwPT1weXavBTWZU+Yyw66VR+od9NpzoE/22Ln6hg45jv3AZyv3V7L5ulXNlhNk7jPuRqbz/qwtO3GC/lb6yAqyLtPMdNQJTU4S5Evwb9e4zWxqUjvFBWajRcXm0qfKKh8L+V5V9145Bfb7Kj3t279f9VTuoM1fybbhr5GJSB0qRyDjQquAOmuMijcBxITAlRcgS1TlZ9zEIYsBgqo9AtL5s6pSdu090PVNHceTh1poq801I5vWgpKhnrLSU4N8ufpIYIx6TEZg0AlNRhAxELHvF5aO2lqcm/QCUaNyJ0qSYlU2itFAVe2BvCHVi0PSAEjI0SfIhZZ6FArp4LtjvZG8wUdMXhibtbZo37q8zY2fmbjICk0ZgCorwguohBjsGo0QMdsw+2g7oPOmHYUvjcuvLpj6FuTVv188gihZLzkT/pAuemTaJfUj2I+Pzt2yzgh7LitsLXft69tgsV2UEtiPQ9SDUNfZY2r1QTCDnRCe6YI/G1A4CufVlU5/CK0ms6MbCOYLPaEfUjaVggfla8RXCryhHFHJblO8RNvEnbEumuuVEpb5WIU0MpOrK4HxGoFcExq4IsQ6N4a5+X/dVzc57BXyklUXrUZqAc32TQNPEvkxRWB6p60d3jAt7Xbm1aJvP/lzlx73Ile7HvEdIW2jTp8SX6LhvXLwRODgCbQ4GfTbmssXguQiVdrH302ebhlxXHsS66R5YNJp5uRpOMO6uKQ+a3Wa0oakpwnhCSBfGRV33tcs3ApUQGKMi/Hm1kIE0EfuAOErbOrRS11dKPFNq9mEjNTngNc7k1yq0j+U3ltE/krWhLaviXBFSzRj/Wwme2J7H6UsOIzYZgckiMKY/K+4RxHaEE71GF78mXk22h4bTMJZC42G1TYxm4kBLucw6+nAGf6zqieHP2pqNTk0R8tQln8+2Tu4YzpNsSYxAhsAYFOFMMt9PnAdM5g/KzBBDCFP3CBC+i35I9EFdXLlmtbzMEBA9UZ/Lb/EEDOpvo+58ttnVOYs14a6VjUAKiyInM/Z1rVKcyQiMAIGhK8JNx90AK0s1LNmY+kMgd6Og5kuLP15DhLnyROOSPvd387qJPsRMF8OQupQHc2hz/7GuTE3zPUQFsFcItfGy0FQe5zcCnSEwVEWITyDLWHfa0PI+B83OgB9pwV+U3BcKsjfZP0LxsM8I9R0U/Vmq8y6hHc/V9Z0b9Em+b133BIoGIrSeldk+IemsCFuH1gUODYGhKcKLCyDM3JcbgOLNHf8vG8Uc7il6qqq+V1Z93WcoLr1RJOdFMpPqg/A7fVNWUZMXrNyNh+gsr+6jIR3XwfmH+JFOYYbbMVQufswI1B3EumjzfVXoTcTRLzDVw4wBI4dVFxW7zNIIzJWyrdidM5UVLVG/qvtTxU38E0s3pHieWHVIxJ7nw8RVX7TyZdEvqQyOZCKCzdgpzZz7nrGPHTfLPzIEhqAIeXt+oPhmG7DjjZS3UQYo0zAQwAUB45BETcJw5UuUTaPWVEXoOcoQl9+JeMOqA4fklqU8kDhtSrFZy5Yx1HRxpnt9CYlCNBmBySFwKEU4F5K3FfP5r7agSggsQm+9e3Koj7tBS4nP+XuJXq+Lm9Zs0qbDcwmPd1KzvKrZZsqAIo+rEAz2PyYuYzzDs/uOrNIpKYwYd7SLQ42r9pfTG4FOEOhLETLg/bj4lmKiiHBK+TbiAN1FMcB8vpNWu9AmCHy/Mv9lKOBzuub0+bqUR61ZqyCsFPnsg05XJZywEA/wxXiGl7DVHgE4ougyIc0U99KSuwlYjDlsXB/PkusYKQJdKsK5MMEsHbN7rstQ09BdZepwmuYIfExF4DqRqIl5PS9JLIleMZRHbNPbNBezdAnEp12ImQkmYkUCg553biiF5xlL0Xw/e0qzwdTsFHeU+y7Hi9Kd5YRGoG0E2nqwf6AYyBgguOazCjGr4OyzqoYKVepw2vYQoH/b9APc5KOIIkQh9kUoQ9xB4gwv1Y2DPKH8ZgVvkgnFiFXt1GipBqWl8CYvPFPDxe2ZEAJ1FCGDIDM9FB4DA5+81VclfJT+u5jB7lVVMzv9wRGIEVpWkqbpslkewm2tMolo0icx6KPQ4jJpmfrbillapq6+0/B/Ty89U25n37i6vgEhUFYR8mdgqWgmrqP0aDJH7zBgMuD9vfgVA8JhaKJghMEsGVoPTbhCntx37qr6Pjlg1xE5Drgp/4kuMJ7ZR+T9z+Ibil8kvv2+DDt+X+g3fFmvV6KMldKcLV6WSDvWJNGgyQYzY+1Fy70TgbKKMD+PblehKLy1GIUHp2t3xWYECCJwIzFHSxF/kyW4fEaCEcbzxAy8QyGMTAhanYjls0c1FG7Tc7ZvifTmqhPDlrjHeIbum7xocYI9fcJyKSse5xT9Qh3fKX6D+I/Fx2LRzAsOkWZo77Ua9rGzG4HBIVBWEeYBl2kIb8Ious+IV+J1wYNr5EAF4lTzu4k5xaEsNYl+UraOsukIg4dDPEoDIlILyqMJzYoyYxk8XxwEzPOV01xfbDJaeYq+Z/ZiageBN6oYZttQ2TGjnZpdihHoAYGyDzXLIwsxg1Ka6fUg3mSrwNqQ2V+KtVmloUNShrQhHot1Dd2/p0pjNqRd6rvop0iStRhlyPOXaFO69JuNOhp2QpZ9rvu0TzhFy9h20XJpo0OgrCIcXcMGLPCuATyJ/We6YDmKvUJCeEVif/UXxSyV1qGFMiVF80RdM9uvS9HhmjLa2EPa5E5B2Ssx+4Vrca6Ao/yv1M2t6zbI+TYiMNe3SRHy7D3ZOBmBKSFgRdhvb3KI8EM3VEmory+L+WTAj4Syeb4476u6fYciSftpXOczraqItG09Sv3sy4EDMTsj4cCOzP9mh5BtKOOqGEw9fYyneqLGljFgmjombt+EEKg7mE4Igt6aks+eqBhLXGJb7qPcMIX0nBVXJwYriiQaljCoMbjVpagI/1GFsHfIZ1NaqAAc2qsQJ5RcvkoGpy2NAAZDKMQmBzKXrswJjUCfCFgR9oN2HtyZWtnrWxVcRop8Nol16Vxc1XIxN3xaq4wm/nooUkKUJVoWbSvTpn1pFkpQRRnaz20fovV/jy88Hjfq4+icA0TAD3T3nYJiyI0/UIBVHdBRer8tjubrD9f9Yyo2gWXHv8jyNJkV4upB5JXk8kH4tTuKaWMbtOklYlO5U4zz2QZ+bZXBiRy4pUDEDa5yQkdbMrgcI9AJAlaE34A1+Y6hcHDIRuGsi5/5xDil6sGxuEigJCJhVYl1ZR3C0ftJISMWvOzxVaWVMsQTI2hfk73CfLbKci/Lvk1opsxPF+MnuI+anjC/r3z/fr7zxeOm+jxE2dgbgc4RsCI8D2JcAPhz74smglJ7sLhsSLil0sbZIDM6lFldQjnEw2wph9Mg/qpigZtie2JBev+K5aTkc13wkkB0mUQ31gX+Z3XoSsqEcs2DWoM7GMQXiRPds8y8rlOR85RGgD5OlqPEBGYZ2mQEJoHAsStC/twoKj7LEgYZzHj2BQi/itK8LxT6UV1zCOyqbEVb0sXTAEhS168QxRGNZiiLWSGzzDqUGwMxI2T5rGp7KQcn+bxPMAzCQAiaiYnE8+d1BHWeWgjQHzHQ+rGPHbVAdKZhInDMDzPLlktxPuugp/DV+6L4T8TMEq+9ofvYB9vly8fMjQE7EUYqVaLIbHtikDnOMusqwk2zwrXKbmI4g2HLIgh+ouuypvbzAs94vFMq6j/pggN0P7sNFH/fCwI2mOkFZlfSNwLHrAgJCXaDDHCUFftSuSXmrfQd8SzjET1YbbI8tNrQaSy14vQdiQH+4y10MLMl9msSlXXB2FQ1sse9QtKciMsqr7xMXCcIBsDSZqJ9lpxzJdwUJi3lbyJPC3C7iIBAXI1w9B4/GpNB4BgV4aaBl70/Zla7ljtRmiidGE+TWSMzlWX2RCSfq/T1Y3XxkJaemtwAp4mimEmmfM8RMZsMcmCRW8myLPwWMUG1Oej2XPHtxBjC3HIHLrTtLPGqJexcTDME4gue9wmbYencA0Lg2BQhkUqYfeQuB5yv+I4S/cLMEKOQy4W0DNJni1EAUIzCwf2nxbdtcTCfq6y4V0MdTfoRA5ncwrOuNSqyECLtV8RNloE5IJdl1qo+kiW60EkaIOAIMw3Ac9bhItBkAB1uq7ZLRgzKeDwPhi8osGdWaAyzGN6G47mMa92fKWa2sygG8VQksyCOEmqT4l4N5TbtRxQfLwORUGRN4pDm+4X72s/+HwqZ/jANFwECn/NC+U/imRi/UZMRGDUCTQfQNhrPWyaOummvCn8+9prWYvbhCD7N2W+rhpXlVpwUV9fQhMH6h8Q3CzIx03yqGGd1nNYT1a1jV3Nfrx9/OCT4ngKruhBtcrIH/ya+hcjCSwNO//Mdgr1Gv/FiUeVlpG47na85Ahx8zAoH1MWz3VxCl2AEKiLQtyJkQIRn4lPEnMK+a5CMzUEpss92UrGNKTkWoP825G1qxZm7C7xUZWOJ+TZxdHL/Ud2/rqbM27Jx3t69w49Yeq4b1rFU/nxvr+msMIpE+Z8Qo7Rx28DH8L3iVUO5nb1fBOI+IXvr/I9NRmDUCPShCOdCCKUB5yev1wGvzlso9TIIJ/qwLmZ1Ks/y5EYxRKNhDzGejtB0trZJTBzz48GzWHmetNCetcqIvoUsg9U5M7EFUVzEQBHg/xz3qHnmvZc70M6yWOUQ6FIRsuSJ0QN/nCpEdHuW/lBULNlxPNGlsgIeoXt8y6pQ3Fdra5aWuzKgBONBtcjXxAJzW/vywajOy8Gmshf6Mg9yjdUm35uMQEIg/pfaevaMrhE4GAJdKEKUF1FAfmpPq1gWxViF8GBvF68KzrNdWF88SJwv253ou7L+bvmMsK0z63JXBiLJxDBjuA0QAaVtmqnA6Pawy5SdtBCfc/G6YJa0kA38mfm9WYzhQ244w54nhkD0lckIgEAe3aiLccRIG4HeEGjzAT5NUmMcsc1snv0E9vlwNVgVXKWhm87zQwGwX0Z5++hdSpBObqh7lt+mOjY5z6d0yMWMsG2aF4PRtnr4HU7Bw8vWD57IHB32yYs1Jy8ivLyYjMDdBAGBJxLdVRfxKC4jZARGhUBbinCpVrNMuGkPkJkGAZ13hSMrCxrLof8hS4zRBQGe91FUhG0u59BmLFsvukGArowJcjcQXj6Yyd1BnC/N7sNl0+/MEKN7CGm6WOKtI5vzHB4B/Gg/EsRgJeRqhxfLEhiBegg0VYRzVcubIa4JOfFHeai4DQUYy2ZmiMVnDHdWZmZINJOLFwWxB5mHFquH4Hm5luJ86Zbv12IsOtumvL6/VgVXqFjJV5X+AhXyEEGH/pwyofxxS2F/GxcejJ5YxeC5YTZM+LhXi1dTBqFk216udKeHtNfX9VtL5nUyIzAoBJooQmJpbpt9dH1I6lx1Y9QxC2gSGYaZ4ee3IMz331H8RpzRGCqtTqcQZYbQaZTFUlHu5E6Za3EXirDsYbUMTMzICW8GVqtCJuRiJpvOXDxV18mydxsWbc6i6+DdVZ65CualCNeX6P+5qz5w5AWPAAp1j5rqqj19lbtURW0Ef+9LXtdjBLYiUFcRbgpYnSrpa8Bk0HpxMcCnunedgRdPgzhRhrKGNtvAYzkozYSZkbJcmRRtyrPWRduKkIEbJ/Rv2yJYGqTr+OjNisFtkZXNjFgJc54AABJGSURBVDO6VYz5L0UbOWEdHFF+TQlXHJ4FlCKHLhNxhX6nH6ZM4BfdKGhvF/vhU8bQbRsIAnUU4Rsk+6bZ1CGC8GLNiCN7ImZALNFsojhja+NPy0nx8ZDdL+i+a0XIUhRLUjmxF/lC8QvEbfh0MVv8GfGiKA+/xf8xkGe2jhgzZUL50Z6ys75UD88KM+eqPrAsqf6RGEW5rCP0CPLkfrS8GH5gBHJbRCPwTQhUUYR5MOlYEErwXuJPHQBfBpm4RLPN761tRUhT2TPjJPVttNYPbc4I2XeNAb+pl9nhrhMcDtAlg6mSGd/PisvO/HDjAWP2k1n6JEoQCo2gAhwtxQkk6fzKq+uaWfklSrT2K0rDiwrL96ymrErkGUMS/IQfGARtyy1pDG23jBNCoKwinKvN+YkHCYa+lkJ3wc5MKB6wS+zSGFybvG0HqqbMi4hRQuyXborA0iY2r1UduKfkhPtIjDIzocezVlNmyoXyW4i53kXRlQerW6xlqxBxcZkppn5hr5VVAereRWkGv6xS2QDT5isUuN3cd4ByWiQjsBOBMoqQE9q3WYPtO3S1L/jzPyQDDEooEt/FmWOZtpeVHyVM2clPMeVry6E+lz3KdU/dYJx07MSS5/3Eix1AsEy5EnMiCNwlzVU4LgWPFOez+FQvs01eYlhRGSNhWcsznohtkxhecIxtssxHiMA+ZcCfedNMkIefMGVt7Ee1BXucFTLgzbKCcaKPh+OyZLluq3KVg4n934ovlJXZdFa4y2GfqpqW3yIEvReFuwN7f8sN/Z2E+QddoPRwuWHWdwhiGZWlVfaUsTbOadty/iFkrVrn7ykD/quJ2v5fVZXH6Y1AZQT2KcJNLgGcpPDnxeBTucIOM+SRZ/JgwAvVHeNoYjV60rI8+RFMFM/+0DYLz33V5yHcSL8Wz0JGLPVW+wqa2O/s+SXjl21NY78P5YcSrLrk2SVcLKXy7NGGaHT2y7rftd/cpUxNysY2gOPHEnXxv2oin/Magb0IbFOEDMAYYeRLOmz2s5SDY/HQiP06AnZfshBspc9ozj3XfZzddjGT4s34RJwrvqW+y5dq9+GXy0t6lqiZ2TL7hfCNJBbrMRBLn2nvL496k9qfZn/gvR44KPzHniXGCC0R+72c3zgkxb0PRhQ7e57JqtZ71vsQ8++DQ2CbIsyD6iL4ofaiGPg5yojDefdFqWEAjPuAcbY0028xUHU6P7DtTmGQxvIwKqiqAQY2xVVFTtpDO9LM9kTXvIFPmRZFn9LubZRmf+AxJppLWEITRkOvLl7QusYEIxnaAbHvyWoMnyYjMAoENinCJ0jyPHD2IYxiGBweLU4xDAlxdQ0x+3C7aJebRPwNi0EGoi5o04vEvmXoKMfLdIPla6Rf1M2TxTFm6iF8N7vAa1eZa/24yZmffeC090easRLP4GPEcZl0bPts+YvbIcaLsfa/5R4AAvngzCkD98/k6vsNFTcEzNHT8l8Up8wAkTu6xzZGRcjgSXldUBNFuOlF5ERCMvO7hZhYl4mOYcDBwOU6RYPT0id4rLrouAOViX8i/oWJ+v7PNW02y6Lx4OtjeEFripnzDwiBqCTyt7qPS86f7nnA4Q/FHuSmANaP1/ecS7iPcgOTuDwaFSH7MF2cvj5TuXEJFnkZtON+5bY2bIocQyxLTtygDJZEFyEzS8ZTX4ICTwxL1uKuXR72PVtd/r7MnvtL657/4Fgoxh7mmeTZNBmBUSCQFCEDDctuyTjmEP5NGJrg3pCHwGKWyiyPgbAscdhsWlKNb6cov+8KhVRZrixbd66syHdH8b79TdItxfElgMNw7yJeiVGGHEOV6Jm6INi3aToI8IynZWD+D78/oqblz24X/60RwWFRx4QADytKEGUzC4L3vTTDn+ju4ni0EpZoyMFSYNUDYaNPIcGn8eOCVuKbhnZeV9dt+pYtVF500aAqymc2WMYS8LNKh/VroniAcO4H6WNvAlATuYynimCZzZFQY6GlBO0qYMVYMLCcI0UARcgy3izI3/e+U/4HQhT88ZgFntTENV9iTMujK5UXFWFcNq1Z1dezsRSE3FGZ82PZlwpeSDhNIxFBC5APRQ4xS0+uIVFBNpXb+YeDACsHzw3itPl8Vm0lq0ME0Z6J10XmeXH998X9P+pzVVwv9JleAknf1f571XY4vRHYiwCKMO6b9e0isVT9dxVHf0WWMlkG5NT3upRv3idnZRysCcOVqKyS2icH8nPSwLWzhLtOw8jLzOOlRtmeUeBEHnwHMR5xlP99vTLO36Oh1YmagJFU1zRXBTAviZcX4/7DfVli2T/GXPUeYVnknG4QCERFyMCLP1BfxhdYhrLBTuipRG0648a9ujSg5LMuli1ZHm1Km/z+Vir0duIyJ3KwHEqwglkQJAYOj8fd2CKvaW8NOz8vhrz4QBhKccZm2zRXgTABCuIz11Y9Z6mgRVuFuRwj0DUCKMI7FZW8Sp9lBu02ZOJPSIxCgvYmansZKDr5puDXOLt/OmvAbXTfxBqRtsSINRSPKfmlKgD1/Ur7lyE9MhK7FFqK495L30vXFZrhpC0gMFMZ0eqYGeFJC+Xip3hDMYo2Dw4fi2cvmxdEXoiJJbwumDTz4ppTN/gvcfIKvr3xWf8/ume/P98rb6EJLsIIdIPAoSy7iKnIWX6JMNZ5QMtNjLM0jG2uXPy5T/TJm3Ai/ujMCssYs+QiUsdviGfhh7/TNYPNKyu0Z6m0UdmhFHEDgeJS2YezuipU4aQjQiD2eZMVAJ5LXpyuKt5kYczSPf+Ns8WrAp/0WQUuAomzLYBixJoZox+TERgNAodQhPNicE8gsdfFn7TOH3AX0CxLchgq9FUxIc++LMY9A6OWSOwd5tF0ynQix87EiCDkqfsGH/dq0xJxjlVbe5pl2uY0h0NgqarTixH/C1ZLyhIvZ6eJbyKO2w4p/1t0QZm8qPFpMgJHj8AhFCGBhvGNS9SVDMwwccJPFE+jYCmU0wsiVfXbyo1bKKtqTNFU/0wXcTkM1xEU7OvF0a+S/SL2jUzTRiA+D2UMrrCS5qT4+RZY2PLg/8CKwmra0Ll1RqA6Al0poW2S8EeN+2ksK8Yl0uot2J5j17FM7G+wD5KclymFfbnb7hko2NPEshbrunzQabKERf25GwunfxBSLRHLTfEFok2sXNawEMitnrdFEOJ8Q56JUzeIz2oFL02v2PNMD6vllsYIHACBvhXho9RGTuxO1LaBTIRwoZu4YY9ZOJFaEmFB+iLxv8hwR6Gl/T1cFQjDxmyRPZBkwJJ3FTM4Dir+WIM+5DgerEO3Eb+/rUH5zjouBGJw9fx/yrPNakf+PPLswix/rsfVXEtrBA6HQN+KkFkXszHozWKs2LqipQreF+mCNJzq0CTmaJsm7tFIIuJyops+/Mm66guXWx2B+CzgN4p7DS+RzAAxfknEaSwEn2BZvo7BV3XJnMMITAyBPhVhHmG/TZ/BTd0SjzLapUjmypy7P5TpZqztOCliVXCZPPvSIEt+Pl3TJdd9dfr3YSLA3uD1CtGwxGT2h6tPIpzeORme56NJ8Ilhtt5SGYEeEehTEeYuE1hpYq3ZFcWlpTJKNzrgb5PpS/qB5UvCYJEeK9S2aaYC52I+mTXj32k6PgR4Bra9oNW1cj4+FN1iI1ACgT4VYTQGKWMJV0L8nUlwasfoAMK/CeOTfYTv3g+JcXBnufT8YhyEsbZb7svs341AiwicqKzo70rRKzHxSJvsRbcooosyAtNAoE9FiKN5ikBR182gLOpzJYxv07fWfRUH97L1OJ0RaBsBlkD/ixir50hdGpa13QaXZwRGhUCfijA6jPNmW8VJuCqoC2VIFqN9zD6ryuf0RmAbApv8U8ss7RtRI2AEaiLQpyKMh+J2/ceOirBNq86aMDubEdiLADF/Y2iyc3V/iSKXIwrthc8JjEB9BPpUhF+RmBcoRH26Pu9RX+y9OeNbta0u98LlBAdGYKn6o6sPfql/KE4+tye6tvvMgTvJ1U8Xgb4U4VwQxj27to4/2tYz0QdrpURdLsNO9+lwy/pAILr5UF96cYvPsGeEffSE6zhaBPpShFhj8pabqG5g6rIdFfcj76NMLMWajMCQECBSEEHhZ0GoJ+uaAA/Qs8V3Lq67/r8MCRfLYgR6R6AvRZjH/ezyj31/ocixTomuoguf5t77o+UKdyCw1G9xKfQLuideKOf/JXqvLlIEGRzr8xNTDLARMAItIdCXIlxI3hj3s6vDZTmp4cXiWYFPOpC3JbhcjBFohAAvZczy8v3AB+u7PHACL2/pGKXv0/W6Uc3ObASMwFYE+lKE8bR4hLm+GLeGNmmuws4Ux3MFicvoQ0LbRNllNUEgLtlTzol4mxFMioyEAkQRmoyAEegIgb4UYR5Mum3nYM5i40w2lGEiovM/qCPcXKwRqIrA25WBE0wS7QqTxkwwLedbEVZF2umNQEUE+lKEC8nV1dIoy0wPF39raDuWdw8RM4iYjMAhEViq8ruLLxOE2GcFOlPadFDzSte2ej5kD7ruySPQlyLMDVj2DQRlgWeQifst5GPgYOBxRP6yKDpdVwgQt5ZwadcqKvikPtkf5xndRZxAwnYC1HU4wq7a7nKNwGgQ6EsR5u4TDARN33JRgncVXy6gbef50Tx6kxd0rhayUnHz0NKyWwI82+kFr62XxskD7gYagboI9KUIkY8DROPyUBODmdz4hvLLDjJ1sXI+I1AWAZQgjvIXCRmYFUb3iF1lPU0/pshL9oMti7rTGYGaCPSpCONbLuLWiS7D4PBY8UWz9nbljlETVmc7YgRyn1mgSCfMl4UlGtZcWZk+WDaj0xkBI1AdgT4VIdLl5uP7FBhv1DgTkw7XiLgMmlrbdQDv6qg6x7EiwMse+3vpHExwwCm+yn513EYgGtMpxwqm220E+kKgb0W4aUkTA4I/En9a/HExp7JDdxD/oBgn+U30Tn35BPFJX2C5HiOwA4GlfouGW+xX85K2qoja45QedyDIe94VwXNyI1AHgb4VITLiRrGoI2yR5+X6PEf86+IvNyjHWY1AWwiwHIrSu2QocN9qx7a648kpnEb/vLaEdDlGwAhsRuAQihBJojFA2b7h7fj3xC8pm8HpjEAPCMxVB0cmXSzU1cTSM20frFWeI8r00IGuwggcShGC/A3Etyk+Z/qEc1rpCxTga8QOnO3ndYgI5CfK74oYs09+lGo6roxnv6mL0b76/LsRMAJC4JCKMO8ABoGPBIWHwQH7hyYjMFQEcgvRpnt6SzU07TM+QNfxFJWhYmC5jMDoERiSIhw9mG7AUSFwcbX2lWJWNiCMvTDuqmIhmgP2Hn1x9eJL+8Ue1ePkxh4SASvCQ6LvuseMAD6t7HUnqmsck/LH2SU+tjcRf27MAFl2IzAWBKwIx9JTlnNICHC6PJbLiTgy6cYNFBfWpnEboImxzZBwsixGYBQIWBGOopss5MAQ4LT46N96mu7zg3WriPwiJb5tkaHpPmOVep3WCBgBIWBF6MfACFRDgCDarw1ZVrpuYt25VP7oiN8kBm+1lji1ETACX0PAitAPghGohkAeHekMZX9FtSK+njq3OvWRSzWBdDYj0AQBK8Im6DnvMSKQz+Dq/Ie+W8BxRmecCTadWR5jX7jNRqAVBOr8iVup2IUYgZEi8HTJfbcge50ZYe6ET3i2R4hxwTAZASPQMwJWhD0D7upGj8BCLSBebqKzdMF3Zeh0JXqqOJ6i8lbd3168LlOA0xgBI9A+AlaE7WPqEqePQDxO7H+qucmpflfLmfXdO0twovufmz5cbqERGDYCVoTD7h9LN0wE8qDxu/z+iEDzJPGdQlP+RtePFKMITUbACBwYASvCA3eAqx8lAheW1G8SX6uQngN07yteZa2Z6x6DGD4TcawSxyuZjIARGAgCVoQD6QiLMToEODyXQ3QT4QgPE3/088WXHBz9S8X1p/T5ZPFydC21wEZg4ghYEU68g928ThFgtpcrts/oOwxgLi++Wqi9jnVpp8K7cCNgBM5DwIrQT4IRaIbAg5T9sXuKaBqQu5mEzm0EjMBOBKwI/YAYgeYIXFNF4Ft4ZzHnaEZqclBvc8lcghEwAnsRsCLcC5ETGIHSCKAEf0Z8ivgL4ueI31g6txMaASNwEASsCA8Cuys1AkbACBiBoSBgRTiUnrAcRsAIGAEjcBAErAgPArsrNQJGwAgYgaEgYEU4lJ6wHEbACBgBI3AQBKwIDwK7KzUCRsAIGIGhIPD/AGjw3jJOnSfjAAAAAElFTkSuQmCC" alt="" />--%>
                                    <asp:Image ID="imgHOS_SIGN" runat="server" width="80" style="position:absolute;margin-top:-35px;margin-left:-50px;" />
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <p>
                        <b style="font-size:12pt;">คำรับรองของผู้ขนส่ง : </b> ข้าพเจ้าขอรับรองว่าได้รับมูลฝอยติดเชื้อตามที่ระบุข้างต้นแล้ว และได้ขนส่งเป็นไปตามข้อกำหนดของกฏหมาย
                    </p>
                    <p>
                        ชื่อตัวบรรจง <span style="display:inline-block;width:630px;border-bottom:dotted 1px;text-align:center;"><asp:Label ID="lblDRIVER1" runat="server" Text="lblDRIVER1"></asp:Label></span>
                        ลายเซ็นต์ <span style="display:inline-block;width:250px;border-bottom:dotted 1px;">
                            <asp:Image ID="imgTES_SIGN" runat="server" width="80" style="position:absolute;margin-top:-45px;margin-left:20px;" />
                        </span>
                    </p>

                    <div style="border-bottom:solid 1px;padding:0px 8px;">&nbsp;</div>

                    <div style="padding-top:10px;">
                        <b style="font-size:12pt;">สถานที่กำจัด&nbsp;:&nbsp;&nbsp;&nbsp;</b><b style="font-size:11pt;"><asp:Label ID="lblFAC_NAME" Width="400" runat="server" Text="ศูนย์กำจัดมูลฝอยติดเชื้อ อบจ.นนทบุรี 2"></asp:Label> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ที่อยู่&nbsp;</b><span style="display:inline-block;width:440px;border-bottom:dotted 1px"><asp:Label ID="lblFAC_ADDRESS" runat="server" Text="หมู่ 8 ถ.บางกรวย-ไทร์น้อย ต.คลองขวาง อ.ไทร์น้อย จ.นนทบุรี 11150"></asp:Label></span>
                        <div style="height:5px;"></div>
                        <b style="font-size:12pt;">โทรศัพท์<span style="display: inline-block; width: 300px; text-align: center"><asp:Label ID="lblFAC_PHONE" runat="server" Text="025971261-2"></asp:Label></span>โทรสาร<span style="display: inline-block; width: 300px; text-align: center"><asp:Label ID="lblFAC_FAX" runat="server" Text="-"></asp:Label></span></b>
                        <div style="height:5px;"></div>
                        <b style="font-size:12pt;">คำรับรองของผู้กำจัด : </b>ข้าพเจ้าขอรับรองว่าได้รับมูลฝอยติดเชื้อตามที่ระบุข้างต้นนี้ ปริมาณสุทธิ<span style="display:inline-block;width:430px;border-bottom:dotted 1px;text-align:center;font:18pt bold;"><asp:Label ID="lblWEIGHT1" runat="server" Text="139.00"></asp:Label></span>กิโลกรัม
                        <div style="height:35px;"></div>
                        ชื่อตัวบรรรจง <span style="display:inline-block;width:250px;border-bottom:dotted 1px;font-size:15pt;" class="center">
                            <asp:Label ID="lblFAC_EMP_NAME" runat="server" Text=""></asp:Label>
                            <asp:Image ID="imgFAC_NAME" runat="server" width="80" style="position:absolute;margin-top:-70px;margin-left:-55px;" />
                        </span>
                        ลายเซ็นต์ <span style="display:inline-block;width:250px;border-bottom:dotted 1px;font-size:15pt;text-align:center;">
                            <asp:Image ID="imgFAC_SIGN" runat="server" width="80" style="position:absolute;margin-top:-45px;margin-left:-35px;" />
                        </span>
                        ว.ด.ป. <span style="display:inline-block;width:250px;border-bottom:dotted 1px;font-size:15pt;text-align:center;font-size:10pt;"><asp:Label ID="lblFAC_SIGN_DATE" runat="server" Text="03/07/2020 10:54"></asp:Label></span>ที่รับมอบ
                    </div>
                </div>


            </asp:Panel> 
        </div>

<%--        <br />
        <asp:Label ID="lblBASE64" runat="server" Text=""></asp:Label>
        <br />--%>
        <asp:HiddenField ID="hfImageData" runat="server" />
        <asp:HiddenField ID="hidUID" runat="server" />
        <asp:Button ID="btnExport" CssClass="hide" Text="Export to Image" runat="server" UseSubmitBehavior="false" OnClick="ExportToImage" OnClientClick="load_=false; return ConvertToImage(this)" />

<%--            </ContentTemplate>
        </asp:UpdatePanel>--%>
    </form>        
</body>
</html>

