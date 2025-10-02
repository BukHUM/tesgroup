
Imports System.Data
Imports System.Drawing
Imports System.IO

Partial Class DocA5_Default2
    Inherits System.Web.UI.Page
    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            Dim DOC_NO As String = Request.QueryString("no") & ""
            hidUID.Value = Val(DOC_NO).ToString("000000000") ' "TESD039"
            LOAD_DATA()
            'Dim m_Bitmap As New Bitmap(400, 600)
            'Dim Point As New PointF(0, 0)
            'Dim maxSize As New System.Drawing.SizeF(500, 500)
            'HtmlRenderer.HtmlRender.Render(Graphics.FromImage(m_Bitmap), "<html><body><p>This is a shitty html code</p><p>This is another html line</p></body>", Point, maxSize)
            'm_Bitmap.Save(@"C:\Test.png", ImageFormat.Png)

            'Utilities.JSscript(Page, "fn_fnExport", "fnExport();")
        End If
    End Sub

    Private Sub LOAD_DATA()
        Dim DOC_NO As String = Request.QueryString("no") & ""
        If DOC_NO = "" Then Exit Sub
        Dim SQL As String = ""

        SQL = "select * from tb_transection where id = " & Val(DOC_NO)
        Dim dtTRANS As DataTable = Utilities.CONNECTDATABASE(SQL)
        If dtTRANS.Rows.Count <= 0 Then Exit Sub

        SQL = "select a.transection_id,sum(a.waste_weight) as waste_weight,sum(a.tank_waste_weight) as tank_waste_weight from tb_transection_dtl a where a.inactive = 0 and a.transection_id = " & Val(DOC_NO) & " group by a.transection_id;"
        Dim dtSUM As DataTable = Utilities.CONNECTDATABASE(SQL)
        If dtSUM.Rows.Count <= 0 Then Exit Sub

        SQL = "select a.* from tb_transection_sign a where a.inactive = 0 and a.transection_id = " & Val(DOC_NO)
        Dim dtSIGN As DataTable = Utilities.CONNECTDATABASE(SQL)

        SQL = "select a.id,a.full_name,a.user_level,a.phone from tb_user a where a.inactive = 0"
        Dim dtUSER As DataTable = Utilities.CONNECTDATABASE(SQL)

        SQL = "select a.id,a.car_no from tb_car a where a.inactive = 0 and a.id = " & dtTRANS.Rows(0)("CAR_ID") & ""
        Dim dtCAR As DataTable = Utilities.CONNECTDATABASE(SQL)

        SQL = "select a.id,a.hospital_name from tb_hospital a where a.inactive = 0 and a.id = " & dtTRANS.Rows(0)("HOSPITAL_ID") & ""
        Dim dtHOS As DataTable = Utilities.CONNECTDATABASE(SQL)

        SQL = "select a.* from tb_factory a where a.inactive = 0 and a.id = " & dtTRANS.Rows(0)("FACTORY_ID") & ""
        Dim dtFAC As DataTable = Utilities.CONNECTDATABASE(SQL)




        Dim HOS_NAME As String = dtHOS.Rows(0)("HOSPITAL_NAME") & ""
        Dim FAC_NAME As String = dtFAC.Rows(0)("FULL_NAME") & ""
        Dim FAC_ADDRESS As String = dtFAC.Rows(0)("ADDRESS") & ""
        Dim FAC_PHONE As String = dtFAC.Rows(0)("PHONE") & ""
        Dim FAC_FAX As String = dtFAC.Rows(0)("FAX") & ""
        Dim FAC_EMP_NAME As String = getEMP_NAME(dtSIGN, 3)
        Dim HOS_EMP_NAME As String = getEMP_NAME(dtSIGN, 2)
        Dim CAR_NO As String = dtCAR.Rows(0)("CAR_NO") & ""
        Dim DRIVER_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("DRIVER_ID") & "", dtUSER)
        Dim DRIVER_PHONE As String = getUSER_PHONE(dtTRANS.Rows(0)("DRIVER_ID") & "", dtUSER)
        Dim WORKER_NAME_ALL As String = getWORKER_NAME_ALL(dtTRANS, dtUSER)
        Dim TIME_IN As String = dtTRANS.Rows(0)("TIME_IN") & ""
        Dim TIME_OUT As String = dtTRANS.Rows(0)("TIME_IN") & ""
        Dim WEIGHT As String = dtSUM.Rows(0)("WASTE_WEIGHT") & ""


        lblCAR_NO.Text = CAR_NO.Trim
        lblDOC_DATE.Text = getDOC_DATE(dtTRANS).Trim
        lblDOC_NAME.Text = getDOC_NAME().Trim
        lblDOC_NO.Text = Val(DOC_NO).ToString("000000000")
        lblDRIVER_NAME.Text = DRIVER_NAME.Trim
        lblDRIVER_PHONE.Text = DRIVER_PHONE.Trim
        lblDRIVER1.Text = DRIVER_NAME.Trim
        lblFAC_ADDRESS.Text = FAC_ADDRESS.Trim
        lblFAC_EMP_NAME.Text = FAC_EMP_NAME.Trim
        lblFAC_FAX.Text = FAC_FAX.Trim
        lblFAC_NAME.Text = FAC_NAME.Trim
        lblFAC_PHONE.Text = FAC_PHONE.Trim
        lblFAC_SIGN_DATE.Text = getFAC_SIGN_DATE(dtSIGN).Trim
        lblHOS_NAME.Text = HOS_NAME.Trim
        lblHOS_EMP_NAME.Text = HOS_EMP_NAME.Trim
        lblTIME_IN.Text = TIME_IN.Trim
        lblTIME_OUT.Text = TIME_OUT.Trim
        lblWEIGHT.Text = WEIGHT.Trim
        lblWEIGHT1.Text = WEIGHT.Trim
        lblWORKERS.Text = WORKER_NAME_ALL.Trim

        'imgTES_SIGN.ImageUrl = getIMG_BASE64(1, dtSIGN)
        'imgHOS_SIGN.ImageUrl = getIMG_BASE64(2, dtSIGN)
        'imgFAC_SIGN.ImageUrl = getIMG_BASE64(3, dtSIGN)


        lblCAR_NO.Text = ""
        lblDOC_DATE.Text = ""
        'lblDOC_NAME.Text = ""
        lblDOC_NO.Text = ""
        lblDRIVER_NAME.Text = ""
        lblDRIVER_PHONE.Text = ""
        lblDRIVER1.Text = ""
        lblFAC_ADDRESS.Text = ""
        lblFAC_EMP_NAME.Text = ""
        lblFAC_FAX.Text = ""
        'lblFAC_NAME.Text = ""
        lblFAC_PHONE.Text = ""
        lblFAC_SIGN_DATE.Text = ""
        lblHOS_NAME.Text = ""
        lblHOS_EMP_NAME.Text = ""
        lblTIME_IN.Text = ""
        lblTIME_OUT.Text = ""
        lblWEIGHT.Text = ""
        lblWEIGHT1.Text = ""
        lblWORKERS.Text = ""

        imgTES_SIGN.ImageUrl = ""
        imgHOS_SIGN.ImageUrl = ""
        imgFAC_SIGN.ImageUrl = ""


        If imgTES_SIGN.ImageUrl = "" Then imgTES_SIGN.Visible = False
        If imgHOS_SIGN.ImageUrl = "" Then imgHOS_SIGN.Visible = False
        If imgFAC_SIGN.ImageUrl = "" Then imgFAC_SIGN.Visible = False
    End Sub

    Protected Function getIMG_BASE64(SEQ As String, dtSIGN As DataTable) As String
        Dim IMG_BASE64 As String = ""
        Dim PATH As String = ""
        Dim DOC_NO As String = Request.QueryString("no") & ""
        For i = 0 To dtSIGN.Rows.Count - 1
            If dtSIGN.Rows(i)("SEQ") & "" = SEQ Then
                PATH = Utilities.local & "/local/storage/app/signature/" & DOC_NO & "/" & dtSIGN.Rows(i)("SIGN_IMAGE") & ""
                Exit For
            End If
        Next

        If PATH <> "" Then IMG_BASE64 = "data:image/png;base64," & Utilities.READFILE(PATH)
        Return IMG_BASE64
    End Function

    Private Function getFAC_SIGN_DATE(dtSIGN As DataTable) As String
        Dim FAC_SIGN_DATE As String = ""
        For i = 0 To dtSIGN.Rows.Count - 1
            If dtSIGN.Rows(i)("SEQ") & "" = "3" Then
                FAC_SIGN_DATE = Left(dtSIGN.Rows(i)("CREATED_AT") & "", 10)
                'Dim arr As String() = FAC_SIGN_DATE.Split("-")
                'FAC_SIGN_DATE = arr(2) & "/" & arr(1) & "/" & arr(0)
                Exit For
            End If
        Next
        Return FAC_SIGN_DATE
    End Function

    Private Function getFAC_EMP_NAME(dtSIGN As DataTable) As String
        Dim FAC_EMP_NAME As String = ""
        For i = 0 To dtSIGN.Rows.Count - 1
            If dtSIGN.Rows(i)("SEQ") & "" = "3" Then
                FAC_EMP_NAME = dtSIGN.Rows(i)("SIGN_NAME") & ""
                Exit For
            End If
        Next
        Return FAC_EMP_NAME
    End Function
    Private Function getEMP_NAME(dtSIGN As DataTable, SEQ As String) As String
        Dim EMP_NAME As String = ""
        For i = 0 To dtSIGN.Rows.Count - 1
            If dtSIGN.Rows(i)("SEQ") & "" = SEQ Then
                EMP_NAME = dtSIGN.Rows(i)("SIGN_NAME") & ""
                Exit For
            End If
        Next
        Return EMP_NAME
    End Function
    Private Function getDOC_NAME() As String
        Dim DOC As String = Request.QueryString("doc") & ""
        Dim DOC_NAME As String = "เอกสารกำกับการขนส่ง..."
        If DOC = "doc011" Then DOC_NAME = "เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.01/1 ต้นฉบับสำหรับโรงพยาบาล(สีฟ้า)"
        If DOC = "doc012" Then DOC_NAME = "เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.01/1 ต้นฉบับสำหรับโรงพยาบาล(สีฟ้า)"
        If DOC = "doc03" Then DOC_NAME = "เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.01/1 ต้นฉบับสำหรับโรงพยาบาล(สีฟ้า)"
        If DOC = "doc04" Then DOC_NAME = "เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.01/1 ต้นฉบับสำหรับโรงพยาบาล(สีฟ้า)"
        If DOC = "doc05" Then DOC_NAME = "เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.01/1 ต้นฉบับสำหรับโรงพยาบาล(สีฟ้า)"
        Return DOC_NAME
    End Function
    Private Function getDOC_DATE(dtTRANS As DataTable) As String
        Dim DOC_DATE As String = dtTRANS.Rows(0)("DOC_DATE") & ""
        'MsgBox(DOC_DATE)
        'Dim arr As String() = DOC_DATE.Split("-")
        'DOC_DATE = arr(2) & "/" & arr(1) & "/" & arr(0)
        Return DOC_DATE
    End Function

    Private Function getWORKER_NAME_ALL(dtTRANS As DataTable, dtUSER As DataTable) As String
        Dim WORKER_NAME_ALL As String = ""
        Dim WORKER1_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID1") & "", dtUSER)
        Dim WORKER2_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID2") & "", dtUSER)
        Dim WORKER3_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID3") & "", dtUSER)
        Dim WORKER4_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID4") & "", dtUSER)
        Dim WORKER5_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID5") & "", dtUSER)
        Dim arr As String() = {WORKER1_NAME, WORKER2_NAME, WORKER3_NAME, WORKER4_NAME, WORKER5_NAME}
        For i = 0 To arr.Length - 1
            If arr(i).Trim <> "" Then
                If WORKER_NAME_ALL <> "" Then WORKER_NAME_ALL &= " "
                WORKER_NAME_ALL &= arr(i).Trim
            End If
        Next
        Return WORKER_NAME_ALL
    End Function
    Private Function getUSER_NAME(ID As String, dtUSER As DataTable) As String
        Dim FULL_NAME As String = ""
        For i = 0 To dtUSER.Rows.Count - 1
            If dtUSER.Rows(i)("ID") & "" = ID Then
                FULL_NAME = dtUSER.Rows(i)("FULL_NAME") & ""
                Exit For
            End If
        Next
        Return FULL_NAME
    End Function
    Private Function getUSER_PHONE(ID As String, dtUSER As DataTable) As String
        Dim DATA As String = ""
        For i = 0 To dtUSER.Rows.Count - 1
            If dtUSER.Rows(i)("ID") & "" = ID Then
                DATA = dtUSER.Rows(i)("PHONE") & ""
                Exit For
            End If
        Next
        Return DATA
    End Function


    Protected Sub ExportToImage(sender As Object, e As EventArgs) Handles btnExport.Click
        'Dim base64 As String = Request.Form(hfImageData.UniqueID)
        'lblBASE64.Text = Request.Form(hfImageData.UniqueID)
        Dim base64 As String = Request.Form(hfImageData.UniqueID).Split(",")(1)

        Dim bytes As Byte() = Convert.FromBase64String(base64)
        Dim filePath As String = Server.MapPath(".") & "\imgs\" & hidUID.Value
        If Not System.IO.Directory.Exists(filePath) Then
            System.IO.Directory.CreateDirectory(filePath)
        End If
        filePath &= "\doc011.png"
        ' ' 'Dim filePath As String = Server.MapPath(".") & "\imgs\" & hidUID.Value & "\doc011.png"
        'File.WriteAllBytes(filePath, Convert.FromBase64String(base64))

        Dim Image As Image
        Dim ms As New MemoryStream(bytes)
        Image = Image.FromStream(ms)
        Image.Save(filePath, System.Drawing.Imaging.ImageFormat.Png)

        'wordcloud2.Visible = False

        'Response.Clear()
        'Response.ContentType = "image/png"
        'Response.AddHeader("Content-Disposition", "attachment filename=HTML.png")
        'Response.Buffer = True
        'Response.Cache.SetCacheability(HttpCacheability.NoCache)
        'Response.BinaryWrite(bytes)
        Response.End()

        'Response.Write("<script>load_ = false;</script>")
    End Sub
End Class
