Imports System.Drawing
Imports System.IO
Imports iTextSharp.text
Imports iTextSharp.text.pdf
Imports iTextSharp.tool.xml
Imports QRCoder
Imports Rectangle = System.Drawing.Rectangle

Public Class WebForm3
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(ByVal sender As Object, ByVal e As System.EventArgs) Handles Me.Load
        If Not IsPostBack Then
            LOAD_DATA()
        End If
    End Sub


    Private Sub LOAD_DATA()
        'Dim id As String = Request.QueryString("id") & ""
        'Dim qr As String = Request.QueryString("qr") & ""
        Dim user_code As String = Session("user_code") & ""
        Dim qr As String = Session("qr") & ""
        Dim buy_id As String = Session("buy_id") & ""
        Session.Remove("user_code")
        Session.Remove("qr")
        Session.Remove("buy_id")

        'qr = "1"
        'buy_id = 38

        If user_code & qr & buy_id = "" Then Exit Sub

        Dim SQL As String = "SELECT		a.id,a.qrcode,a.user_code,a.full_name,a.user_level,b.dep_name,ISNULL(CONVERT(varchar,c.buy_date,103),'') as [start_date],a.user_img " &
                            "FROM		tb_user a LEFT JOIN	tb_department b On a.user_level = b.dep_id And b.inactive = 0 LEFT JOIN	tb_buyitem c On a.gen_lot = c.id And c.inactive = 0 " &
                            "WHERE		a.inactive = 0 and a.user_level in('101','201','501') and (@QR @or1 @USER_CODE @or2 @BUY_ID)"

        Dim _USER_CODE As String = "a.user_code in ('@USER_CODE')"
        Dim _QR As String = "a.qrcode in (@QR)"
        Dim _BUY_ID As String = "a.buy_id = (@BUY_ID)"


        If user_code = "" Then
            SQL = SQL.Replace("@USER_CODE", "")
            SQL = SQL.Replace("@or2", "")
        Else
            user_code = user_code.Replace(",", "','")
            _USER_CODE = _USER_CODE.Replace("@USER_CODE", user_code)
            SQL = SQL.Replace("@USER_CODE", _USER_CODE)
        End If

        If qr = "" Then
            SQL = SQL.Replace("@QR", "")
            SQL = SQL.Replace("@or1", "")
        Else
            Dim dtTMP As DataTable = Utilities.CONNECTDATABASE("select * from tb_qrcode_pre_fix where inactive = 0 and qrcode_pre_fix_code = 'emp'")
            If dtTMP.Rows.Count > 0 Then
                Dim prefix As String = "'" & dtTMP.Rows(0)("qrcode_pre_fix_id") & "-" '  "'02-"
                Dim arr As String() = qr.Split(",")
                qr = ""
                For a = 0 To arr.Length - 1
                    If qr <> "" Then qr &= ","
                    qr &= prefix & Val(arr(a)).ToString("0000000") & "'"
                Next
            End If
            _QR = _QR.Replace("@QR", qr)
            SQL = SQL.Replace("@QR", _QR)
        End If

        If buy_id = "" Then
            SQL = SQL.Replace("@BUY_ID", "")
            SQL = SQL.Replace("@or1", "")
            SQL = SQL.Replace("@or2", "")
        Else
            _BUY_ID = _BUY_ID.Replace("@BUY_ID", buy_id)
            SQL = SQL.Replace("@BUY_ID", _BUY_ID)
        End If



        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        If dt.Rows.Count <= 0 Then Exit Sub


        Dim html As String = ""
        html &= "<style>" &
                ".col-dtl-1 {text-align:right}" &
                ".col-dtl-2 {width: 4cm;}" &
                ".tr {border-bottom:solid 1px #c2c2c2;}td{font-family:AngsanaUPC}" &
                "table {border-collapse:collapse;width:100%;}" &
                ".td-qrcode {width:10.5cm;text-align:center;border-left:solid 1px #c2c2c2;}" &
                ".td-user-img {width:4cm;background:#f3f3f3;}" &
                ".dv-user-img {width:4cm;text-align:center;}" &
                ".img-user {width:4cm; height:4.868cm;}" &
                ".td-user-detail {width:6.5cm;}" &
                ".td-user-detail td {border-bottom:solid 1px #c2c2c2; padding:6px 5px; font-size:14pt;}" &
                "</style>"
        html &= "<table style='width:21cm;'>"

        Dim i As Integer = 0
        Dim rows As Double = dt.Rows.Count - 1

        For i = 0 To rows
            Dim QRCODE_ID As String = dt.Rows(i)("QRCODE") & ""
            Dim QRCODE_URL = SAVE_IMAGE_QRCODE(QRCODE_ID)
            Dim html2 As String = getHTML2(QRCODE_ID, QRCODE_URL)

            Dim user_img As String = dt.Rows(i)("user_img") & ""
            Dim user_id As String = dt.Rows(i)("id") & ""
            user_code = dt.Rows(i)("user_code") & ""
            Dim full_name As String = dt.Rows(i)("full_name") & ""
            Dim dep_name As String = dt.Rows(i)("dep_name") & ""
            Dim start_date As String = dt.Rows(i)("start_date") & ""
            Dim url_user_img As String = Utilities.host_user_img & "/img" & user_id & "/" & user_img

            Dim arrNAME As String() = full_name.Split(" ")
            Dim fname As String = arrNAME(0)
            For a = 1 To arrNAME.Length - 2
                fname &= arrNAME(a)
            Next
            Dim lname As String = ""
            If arrNAME.Length > 1 Then lname = arrNAME(arrNAME.Length - 1)

            html &= "<tr><td class='td-user-img tr'>"
            html &= "<img class='img-user' src='" & url_user_img & "'/></td><td class='td-user-detail tr'><table style='margin-top:-5px'>"
            html &= "<tr><td class='col-dtl-1'>รหัสพนักงาน</td><td class='col-dtl-2'>" & user_code & "</td></tr>"
            html &= "<tr><td class='col-dtl-1'>ชื่อพนักงาน</td><td>" & fname & "</td></tr>"
            html &= "<tr><td class='col-dtl-1'>นามสกุล</td><td>" & lname & "</td></tr>"
            html &= "<tr><td class='col-dtl-1'>ตำแหน่งงาน</td><td>" & dep_name & "</td></tr>"
            html &= "<tr><td class='col-dtl-1' style='border-bottom:solid 1px white'>วันที่เริ่มมงาน</td><td style='border-bottom:solid 1px white'>" & start_date & "</td></tr></table>"
            html &= "</td><td class='td-qrcode tr'>" & html2 & "</td></tr>"
        Next

        html &= "</table>"
        LOAD_PDF(html)

    End Sub

    Private Function getHTML2(QRCODE_ID As String, URL As String) As String
        Dim html As String = ""
        'html &= "<div style='float:left;width:7cm;height:7cm;text-align:center;border:solid 1px #f7f7f7;'>"
        html &= "<div class='center'>"
        html &= "<div class='title-1'>T.E.S.GROUP</div>"
        html &= "<img style='height:120px;' src='" & URL & "' />"
        'html &= "<div style='font-weight:bold;font-size:8pt;'>" & URL & "</div>"
        html &= "<div class='detail-1'>QRCODE :&nbsp;" & QRCODE_ID & "</div>"
        html &= "</div>"
        Return html
    End Function

    Private Function SAVE_IMAGE_QRCODE(QRCODE_ID As String) As String
        Dim qrGenerator = New QRCodeGenerator()
        Dim qrCodeData As QRCodeData = qrGenerator.CreateQrCode(QRCODE_ID, QRCodeGenerator.ECCLevel.Q) 'ECCLevel.Q
        Dim qrCode As QRCode = New QRCode(qrCodeData)
        Dim qrCodeImage As Bitmap = qrCode.GetGraphic(10)



        Dim bm As Bitmap = qrCodeImage
        Dim x As Int32 = 180
        Dim y As Int32 = 180
        Dim width As Integer = Val(x)
        Dim height As Integer = Val(y)
        Dim thumb As New Bitmap(width, height)
        Dim g As Graphics = Graphics.FromImage(thumb)
        g.InterpolationMode = Drawing2D.InterpolationMode.HighQualityBicubic
        g.DrawImage(bm, New Rectangle(-22, -22, width + 22, height + 22), New Rectangle(0, 0, bm.Width - 30, bm.Height - 30), GraphicsUnit.Pixel)
        g.Dispose()



        Dim host As String = Utilities.host_pdf
        Dim URL As String = host & "/pdf_emp/qrcodes/" & QRCODE_ID & ".png"
        Dim SAVETO As String = Server.MapPath(".") & "/qrcodes/" & QRCODE_ID & ".png"
        'qrCodeImage.Save(SAVETO, System.Drawing.Imaging.ImageFormat.Png)
        thumb.Save(SAVETO, System.Drawing.Imaging.ImageFormat.Png)
        Return URL
    End Function

    Private Sub LOAD_PDF(html As String)
        Dim HTMLContent As String = html 'hidHTML.Value
        Response.Clear()
        Response.ContentType = "application/pdf"
        Response.AddHeader("content-dispositon", "attachment:filename=QRCODE.pdf")
        Response.Cache.SetCacheability(HttpCacheability.NoCache)

        Dim sr As New StringReader(HTMLContent)
        Dim pdfDoc As New Document(PageSize.A4, 0.0F, 0.0F, 0.0F, 0.0F)
        Dim writer As PdfWriter = PdfWriter.GetInstance(pdfDoc, Response.OutputStream)
        pdfDoc.Open()
        XMLWorkerHelper.GetInstance().ParseXHtml(writer, pdfDoc, sr)
        pdfDoc.Close()
        Response.Write(pdfDoc)
        Response.End()
    End Sub



End Class
