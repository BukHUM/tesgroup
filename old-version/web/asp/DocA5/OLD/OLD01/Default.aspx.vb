
Imports Newtonsoft.Json
Imports System.Data
Imports System.Drawing
Imports System.IO
Imports System.Drawing.Imaging

Partial Class DocA5_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            Dim DOC_NO As String = Request.QueryString("no") & ""
            If DOC_NO = "" Then Exit Sub
            Dim DOC_NAME As String = Request.QueryString("doc") & ""
            If DOC_NAME = "" Then Exit Sub

            DOC_NAME = DOC_NAME.ToLower.Trim

            Dim SQL As String = ""
            SQL = "select * from tb_transection where id = " & Val(DOC_NO)
            Dim dtTRANS As DataTable = Utilities.CONNECTDATABASE(SQL)
            If dtTRANS.Rows.Count <= 0 Then Exit Sub

            SQL = "select a.transection_id,sum(a.waste_weight) as waste_weight,sum(a.tank_waste_weight) as tank_waste_weight from tb_transection_dtl a where a.inactive = 0 and a.transection_id = " & Val(DOC_NO) & " group by a.transection_id;"
            Dim dtSUM As DataTable = Utilities.CONNECTDATABASE(SQL)
            If dtSUM.Rows.Count <= 0 Then Exit Sub

            SQL = "select a.* from tb_transection_dtl a where a.inactive = 0 and a.transection_id = " & Val(DOC_NO) & " order by a.seq;"
            Dim dtDTL As DataTable = Utilities.CONNECTDATABASE(SQL)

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

            Dim arr As String() = DOC_NAME.Split(",")
            For i = 0 To arr.Length - 1
                LOAD_DATA_GEN_IMG_DOC_NO(DOC_NO, arr(i).Trim, dtTRANS, dtSUM, dtSIGN, dtUSER, dtCAR, dtHOS, dtFAC)
                If arr(i) = "doc011" Then LOAD_DATA_GEN_IMG_DETAIL(DOC_NO, dtTRANS, dtSUM, dtSIGN, dtUSER, dtCAR, dtHOS, dtFAC, dtDTL)
            Next
            returnResponse()
        End If
    End Sub

    Private Sub returnResponse()
        Dim dt As New DataTable
        dt.Columns.Add("URL")
        Dim DOC_NO As String = Request.QueryString("no") & ""
        Dim DOC_NAME As String = Request.QueryString("doc") & ""
        Dim arr As String() = DOC_NAME.Split(",")
        'Dim jsonString = "{""url"":""docA5url""}"
        Dim docA5URL As String = ""
        For i = 0 To arr.Length - 1
            Dim toPAth As String = Server.MapPath(".") & "\imgs\" & Val(DOC_NO).ToString("000000000")
            Dim DOCURL As String = Utilities.host_doc_a5 & "/" & Val(DOC_NO).ToString("000000000") & "/" & arr(i) & ".png"

            DOCURL = convertTObase64String(toPAth & "/" & arr(i) & ".png")
            dt.Rows.Add(DOCURL)

            'If docA5URL <> "" Then docA5URL &= ", "
            'docA5URL &= jsonString.Replace("docA5url", DOCURL)
            If arr(i) = "doc011" Then
                Dim FILES As String() = Directory.GetFiles(toPAth)
                For a = 0 To FILES.Length - 1
                    If Left(Right(FILES(a), 12), 6) = "detail" Then

                        DOCURL = convertTObase64String(toPAth & "/" & Right(FILES(a), 12))
                        dt.Rows.Add(DOCURL)

                        'If docA5URL <> "" Then docA5URL &= ", "
                        'DOCURL = Utilities.host_doc_a5 & "/" & Val(DOC_NO).ToString("000000000") & "/" & Right(FILES(a), 12)
                        'docA5URL &= jsonString.Replace("docA5url", DOCURL)
                    End If
                Next
            End If
        Next
        'docA5URL = "[" & docA5URL & "]"

        docA5URL = JsonConvert.SerializeObject(dt)

        Response.Clear()
        Response.Write(docA5URL)
        Response.Flush()
        Response.End()
    End Sub

    Private Function convertTObase64String(filePATH As String) As String
        Dim img As Image = Image.FromFile(filePATH)
        Dim m As MemoryStream = New MemoryStream()
        img.Save(m, ImageFormat.Png)
        Dim bytes As Byte() = m.ToArray()
        img.Dispose()
        m.Close()
        m.Dispose()
        Return Convert.ToBase64String(bytes)
    End Function

    Private Sub LOAD_DATA_GEN_IMG_DETAIL(DOC_NO As String, dtTRANS As DataTable, dtSUM As DataTable, dtSIGN As DataTable, dtUSER As DataTable, dtCAR As DataTable, dtHOS As DataTable, dtFAC As DataTable, dtDTL As DataTable)
        Dim row As Integer = dtDTL.Rows.Count
        Dim toPAth As String = Server.MapPath(".") & "\imgs\" & Val(DOC_NO).ToString("000000000")
        Dim FILES As String() = Directory.GetFiles(toPAth)
        For i = 0 To FILES.Length - 1
            If Left(Right(FILES(i), 12), 6) = "detail" Then
                File.Delete(FILES(i))
            End If
        Next

        Dim PAGE_OF_PAGES As String = ""
        Dim SAVE_FILE_NAME As String = ""
        Dim NO As Integer = 0

        If row <= 15 Then
            GEN_IMAGE_BY_TEMPLATE_DETAIL_15_HEAD_END(DOC_NO, dtTRANS, dtSUM, dtSIGN, dtUSER, dtCAR, dtHOS, dtFAC, dtDTL)
        Else
            Dim iPage As Integer = 2
            Dim curPage As Integer = 1
            Dim rowPage1andPage2 As Byte = (19 + 20)
            If row > rowPage1andPage2 Then
                For i = rowPage1andPage2 To row Step 25
                    iPage += 1
                Next
            End If
            SAVE_FILE_NAME = "detail" & curPage.ToString("00") & ".png"
            PAGE_OF_PAGES = "หน้า  " & curPage & " / " & iPage
            NO = GEN_IMAGE_BY_TEMPLATE_DETAIL_SUB("template_dtl_1.png", 0, PAGE_OF_PAGES, SAVE_FILE_NAME, DOC_NO, dtTRANS, dtSUM, dtSIGN, dtUSER, dtCAR, dtHOS, dtFAC, dtDTL)
            'MsgBox(NO)
            Do
                curPage += 1
                SAVE_FILE_NAME = "detail" & curPage.ToString("00") & ".png"
                PAGE_OF_PAGES = "หน้า  " & curPage & " / " & iPage
                'MsgBox(NO)
                If NO + 20 < row Then
                    NO = GEN_IMAGE_BY_TEMPLATE_DETAIL_SUB("template_dtl_2.png", NO, PAGE_OF_PAGES, SAVE_FILE_NAME, DOC_NO, dtTRANS, dtSUM, dtSIGN, dtUSER, dtCAR, dtHOS, dtFAC, dtDTL)
                Else
                    NO = GEN_IMAGE_BY_TEMPLATE_DETAIL_SUB("template_dtl_3.png", NO, PAGE_OF_PAGES, SAVE_FILE_NAME, DOC_NO, dtTRANS, dtSUM, dtSIGN, dtUSER, dtCAR, dtHOS, dtFAC, dtDTL)
                    Exit Do
                End If
            Loop
        End If

    End Sub


    Private Sub GEN_IMAGE_BY_TEMPLATE_DETAIL_15_HEAD_END(DOC_NO As String, dtTRANS As DataTable, dtSUM As DataTable, dtSIGN As DataTable, dtUSER As DataTable, dtCAR As DataTable, dtHOS As DataTable, dtFAC As DataTable, dtDTL As DataTable)
        Dim bitMapImage As Bitmap = New System.Drawing.Bitmap(Server.MapPath(".") & "\imgs_master\template_dtl_0.png")
        Dim graphicImage As Graphics = Graphics.FromImage(bitMapImage)

        Dim fontName As String = "AngsanaUPC"
        Dim myFont0 As Font = New Font("MS Reference Sans Serif", 28, FontStyle.Bold)
        Dim myFont1 As Font = New Font(fontName, 32, FontStyle.Bold)
        Dim myFont2 As Font = New Font(fontName, 26, FontStyle.Bold)
        Dim myFont3 As Font = New Font(fontName, 30, FontStyle.Bold)

        Dim myLine As Integer = 0
        Dim myLineDiff As Integer = 0
        Dim myLeft As Integer = 0

        Dim toPath As String = Server.MapPath(".") & "\imgs\" & Val(DOC_NO).ToString("000000000")
        Dim toFileName As String = "detail00.png"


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
        Dim WORKER2_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID1") & "", dtUSER)
        Dim WORKER3_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID2") & "", dtUSER)
        Dim WORKER4_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID3") & "", dtUSER)
        Dim WORKER5_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID4") & "", dtUSER)
        Dim WORKER6_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID5") & "", dtUSER)
        'Dim WORKER_NAME_ALL As String = getWORKER_NAME_ALL(dtTRANS, dtUSER)
        Dim TIME_IN As String = dtTRANS.Rows(0)("TIME_IN") & ""
        Dim TIME_OUT As String = dtTRANS.Rows(0)("TIME_OUT") & ""
        Dim WEIGHT As String = dtSUM.Rows(0)("WASTE_WEIGHT") & ""

        Dim base64TES As String = getIMG_BASE64_SIGN(DOC_NO, 1, dtSIGN)
        Dim base64HOS As String = getIMG_BASE64_SIGN(DOC_NO, 2, dtSIGN)
        'Dim base64FAC As String = getIMG_BASE64_SIGN(DOC_NO, 3, dtSIGN)

        Dim DOC_DATE As String = getDOC_DATE(dtTRANS)
        Dim REF_NO As String = dtTRANS.Rows(0)("REF_NO") & ""


        myLine = 72
        graphicImage.DrawString(HOS_NAME, myFont1, SystemBrushes.WindowText, New Point(580, myLine + myLineDiff)) ' ชื่อโรงพยาบาล
        graphicImage.DrawString(DOC_DATE, myFont1, SystemBrushes.WindowText, New Point(1575, myLine - 8 + myLineDiff)) ' วันที่

        myLine = 117
        graphicImage.DrawString(CAR_NO, myFont1, SystemBrushes.WindowText, New Point(1575, myLine + myLineDiff)) ' ทะเบียนรถ

        myLine = 162
        graphicImage.DrawString(DRIVER_NAME, myFont2, SystemBrushes.WindowText, New Point(195, myLine + myLineDiff)) ' ชื่อพนักงานขับรถ
        graphicImage.DrawString(WORKER4_NAME, myFont2, SystemBrushes.WindowText, New Point(900, myLine + myLineDiff)) ' ชื่อพนักงานเก้บขน 4

        myLine = 199
        graphicImage.DrawString(WORKER2_NAME, myFont2, SystemBrushes.WindowText, New Point(195, myLine + myLineDiff)) ' ชื่อพนักงานเก้บขน 2
        graphicImage.DrawString(WORKER5_NAME, myFont2, SystemBrushes.WindowText, New Point(900, myLine + myLineDiff)) ' ชื่อพนักงานเก้บขน 5

        myLine = 236
        graphicImage.DrawString(WORKER3_NAME, myFont2, SystemBrushes.WindowText, New Point(195, myLine + myLineDiff)) ' ชื่อพนักงานเก้บขน 3
        graphicImage.DrawString(WORKER6_NAME, myFont2, SystemBrushes.WindowText, New Point(900, myLine + myLineDiff)) ' ชื่อพนักงานเก้บขน 6

        myLine = 297
        graphicImage.DrawString(REF_NO, myFont2, SystemBrushes.WindowText, New Point(965, myLine + myLineDiff)) ' เอกสารอ้างอิง

        myLine = 338
        graphicImage.DrawString(TIME_IN, myFont2, SystemBrushes.WindowText, New Point(1090, myLine + myLineDiff)) ' เวลาเข้าโรงพยาบาล
        graphicImage.DrawString(TIME_OUT, myFont2, SystemBrushes.WindowText, New Point(1620, myLine + myLineDiff)) ' เวลาออกจากโรงพยาบาล


        Dim NO As Integer = 0
        Dim NO_left = 43
        myLine = 455 - 36
        For i = 0 To dtDTL.Rows.Count - 1
            Dim TANK_WASTE_WEIGHT As Double = dtDTL.Rows(0)("TANK_WASTE_WEIGHT")
            Dim TANK_WEIGHT As Double = dtDTL.Rows(0)("TANK_WEIGHT")
            Dim WASTE_WEIGHT As Double = dtDTL.Rows(0)("WASTE_WEIGHT")
            NO += 1

            myLine += 37
            If NO > 9 Then NO_left = 35
            graphicImage.DrawString(NO, myFont3, SystemBrushes.WindowText, New Point(NO_left, myLine + myLineDiff)) ' ลำดับที่
            graphicImage.DrawString(TANK_WASTE_WEIGHT, myFont3, SystemBrushes.WindowText, New Point(225, myLine + myLineDiff)) ' นน.ถัง + นน.มูลฝอย
            graphicImage.DrawString(TANK_WEIGHT, myFont3, SystemBrushes.WindowText, New Point(530, myLine + myLineDiff)) ' นน.ถัง
            graphicImage.DrawString(WASTE_WEIGHT, myFont3, SystemBrushes.WindowText, New Point(870, myLine + myLineDiff)) ' นน.มูลฝอย
        Next



        myLine = 1035
        graphicImage.DrawString(WEIGHT, myFont1, SystemBrushes.WindowText, New Point(810, myLine + myLineDiff)) ' รวม นน. ทั้งสิ้น

        myLine = 1087
        graphicImage.DrawString(HOS_EMP_NAME, myFont1, SystemBrushes.WindowText, New Point(420, myLine + myLineDiff)) ' ชื่อเจ้าหน้าที่โรงพยาบาล
        graphicImage.DrawString(DRIVER_NAME, myFont1, SystemBrushes.WindowText, New Point(1430, myLine + myLineDiff)) ' ชื่อพนักงานขับรถ

        myLine = 1120
        If base64HOS <> "" Then graphicImage.DrawImage(convertBASE64_TO_IMG(base64HOS), New Point(575, myLine + myLineDiff)) ' ลายเซ็นเจ้าหน้าที่โรงพยาบาล
        If base64TES <> "" Then graphicImage.DrawImage(convertBASE64_TO_IMG(base64TES), New Point(1480, myLine + myLineDiff)) ' ลายเซ็นพนักงานขับรถโรงพยาบาล


        bitMapImage.Save(toPath & "\" & toFileName, ImageFormat.Png)
        graphicImage.Dispose()
        bitMapImage.Dispose()
    End Sub

    Private Function GEN_IMAGE_BY_TEMPLATE_DETAIL_SUB(templateFileName As String, StartRow As Integer, PAGE_OF_PAGES As String, SAVE_FILE_NAME As String, DOC_NO As String, dtTRANS As DataTable, dtSUM As DataTable, dtSIGN As DataTable, dtUSER As DataTable, dtCAR As DataTable, dtHOS As DataTable, dtFAC As DataTable, dtDTL As DataTable) As Integer
        Dim bitMapImage As Bitmap = New System.Drawing.Bitmap(Server.MapPath(".") & "\imgs_master\" & templateFileName)
        Dim graphicImage As Graphics = Graphics.FromImage(bitMapImage)

        Dim fontName As String = "AngsanaUPC"
        Dim myFont0 As Font = New Font("MS Reference Sans Serif", 28, FontStyle.Bold)
        Dim myFont1 As Font = New Font(fontName, 32, FontStyle.Bold)
        Dim myFont2 As Font = New Font(fontName, 26, FontStyle.Bold)
        Dim myFont3 As Font = New Font(fontName, 30, FontStyle.Bold)

        Dim myLine As Integer = 0
        Dim myLineDiff As Integer = 0
        Dim myLeft As Integer = 0

        Dim toPath As String = Server.MapPath(".") & "\imgs\" & Val(DOC_NO).ToString("000000000")
        Dim toFileName As String = SAVE_FILE_NAME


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
        Dim WORKER2_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID1") & "", dtUSER)
        Dim WORKER3_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID2") & "", dtUSER)
        Dim WORKER4_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID3") & "", dtUSER)
        Dim WORKER5_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID4") & "", dtUSER)
        Dim WORKER6_NAME As String = getUSER_NAME(dtTRANS.Rows(0)("WORKER_ID5") & "", dtUSER)
        'Dim WORKER_NAME_ALL As String = getWORKER_NAME_ALL(dtTRANS, dtUSER)
        Dim TIME_IN As String = dtTRANS.Rows(0)("TIME_IN") & ""
        Dim TIME_OUT As String = dtTRANS.Rows(0)("TIME_OUT") & ""
        Dim WEIGHT As String = dtSUM.Rows(0)("WASTE_WEIGHT") & ""

        Dim base64TES As String = getIMG_BASE64_SIGN(DOC_NO, 1, dtSIGN)
        Dim base64HOS As String = getIMG_BASE64_SIGN(DOC_NO, 2, dtSIGN)
        'Dim base64FAC As String = getIMG_BASE64_SIGN(DOC_NO, 3, dtSIGN)

        Dim DOC_DATE As String = getDOC_DATE(dtTRANS)
        Dim REF_NO As String = dtTRANS.Rows(0)("REF_NO") & ""


        Dim row_exit As Integer = 20

        myLine = 0
        graphicImage.DrawString(PAGE_OF_PAGES, myFont2, SystemBrushes.WindowText, New Point(1680, myLine + myLineDiff)) ' ชื่อโรงพยาบาล

        myLine = 72
        graphicImage.DrawString(HOS_NAME, myFont1, SystemBrushes.WindowText, New Point(580, myLine + myLineDiff)) ' ชื่อโรงพยาบาล
        graphicImage.DrawString(DOC_DATE, myFont1, SystemBrushes.WindowText, New Point(1575, myLine - 8 + myLineDiff)) ' วันที่

        myLine = 117
        graphicImage.DrawString(CAR_NO, myFont1, SystemBrushes.WindowText, New Point(1575, myLine + myLineDiff)) ' ทะเบียนรถ

        If templateFileName = "template_dtl_1.png" Then
            myLine = 162
            graphicImage.DrawString(DRIVER_NAME, myFont2, SystemBrushes.WindowText, New Point(195, myLine + myLineDiff)) ' ชื่อพนักงานขับรถ
            graphicImage.DrawString(WORKER4_NAME, myFont2, SystemBrushes.WindowText, New Point(900, myLine + myLineDiff)) ' ชื่อพนักงานเก้บขน 4

            myLine = 199
            graphicImage.DrawString(WORKER2_NAME, myFont2, SystemBrushes.WindowText, New Point(195, myLine + myLineDiff)) ' ชื่อพนักงานเก้บขน 2
            graphicImage.DrawString(WORKER5_NAME, myFont2, SystemBrushes.WindowText, New Point(900, myLine + myLineDiff)) ' ชื่อพนักงานเก้บขน 5

            myLine = 236
            graphicImage.DrawString(WORKER3_NAME, myFont2, SystemBrushes.WindowText, New Point(195, myLine + myLineDiff)) ' ชื่อพนักงานเก้บขน 3
            graphicImage.DrawString(WORKER6_NAME, myFont2, SystemBrushes.WindowText, New Point(900, myLine + myLineDiff)) ' ชื่อพนักงานเก้บขน 6

            myLine = 297
            graphicImage.DrawString(REF_NO, myFont2, SystemBrushes.WindowText, New Point(965, myLine + myLineDiff)) ' เอกสารอ้างอิง

            myLine = 338
            graphicImage.DrawString(TIME_IN, myFont2, SystemBrushes.WindowText, New Point(1090, myLine + myLineDiff)) ' เวลาเข้าโรงพยาบาล
            graphicImage.DrawString(TIME_OUT, myFont2, SystemBrushes.WindowText, New Point(1620, myLine + myLineDiff)) ' เวลาออกจากโรงพยาบาล

            myLineDiff = 220
            row_exit = 19
        End If
        If templateFileName = "template_dtl_2.png" Then
            row_exit = 25
        End If
        If templateFileName = "template_dtl_3.png" Then
            row_exit = 20
        End If


        Dim NO As Integer = 0
        Dim NO_left = 43
        myLine = 235 - 36

        'MsgBox(StartRow & " / " & dtDTL.Rows.Count)
        For i = StartRow To dtDTL.Rows.Count - 1
            NO += 1
            If NO > row_exit Then NO -= 1 : Exit For
            Dim TANK_WASTE_WEIGHT As String = CDbl(dtDTL.Rows(i)("TANK_WASTE_WEIGHT") & "").ToString("#,##0.00")
            Dim TANK_WEIGHT As String = CDbl(dtDTL.Rows(i)("TANK_WEIGHT") & "").ToString("#,##0.00")
            Dim WASTE_WEIGHT As String = CDbl(dtDTL.Rows(i)("WASTE_WEIGHT") & "").ToString("#,##0.00")

            myLine += 37
            If i + 1 > 9 Then NO_left = 35
            graphicImage.DrawString(i + 1, myFont3, SystemBrushes.WindowText, New Point(NO_left, myLine + myLineDiff)) ' ลำดับที่
            graphicImage.DrawString(TANK_WASTE_WEIGHT, myFont3, SystemBrushes.WindowText, New Point(225, myLine + myLineDiff)) ' นน.ถัง + นน.มูลฝอย
            graphicImage.DrawString(TANK_WEIGHT, myFont3, SystemBrushes.WindowText, New Point(530, myLine + myLineDiff)) ' นน.ถัง
            graphicImage.DrawString(WASTE_WEIGHT, myFont3, SystemBrushes.WindowText, New Point(870, myLine + myLineDiff)) ' นน.มูลฝอย
            StartRow += 1
        Next


        If templateFileName = "template_dtl_3.png" Then
            myLineDiff = -35
            myLine = 1035
            graphicImage.DrawString(WEIGHT, myFont1, SystemBrushes.WindowText, New Point(810, myLine + myLineDiff)) ' รวม นน. ทั้งสิ้น

            myLine = 1087
            graphicImage.DrawString(HOS_EMP_NAME, myFont1, SystemBrushes.WindowText, New Point(420, myLine + myLineDiff)) ' ชื่อเจ้าหน้าที่โรงพยาบาล
            graphicImage.DrawString(DRIVER_NAME, myFont1, SystemBrushes.WindowText, New Point(1430, myLine + myLineDiff)) ' ชื่อพนักงานขับรถ

            myLine = 1120
            If base64HOS <> "" Then graphicImage.DrawImage(convertBASE64_TO_IMG(base64HOS), New Point(575, myLine + myLineDiff)) ' ลายเซ็นเจ้าหน้าที่โรงพยาบาล
            If base64TES <> "" Then graphicImage.DrawImage(convertBASE64_TO_IMG(base64TES), New Point(1480, myLine + myLineDiff)) ' ลายเซ็นพนักงานขับรถโรงพยาบาล
        End If


        bitMapImage.Save(toPath & "\" & toFileName, ImageFormat.Png)
        graphicImage.Dispose()
        bitMapImage.Dispose()

        Return StartRow
    End Function

    Private Sub LOAD_DATA_GEN_IMG_DOC_NO(DOC_NO_ As String, DOC_NAME_ As String, dtTRANS As DataTable, dtSUM As DataTable, dtSIGN As DataTable, dtUSER As DataTable, dtCAR As DataTable, dtHOS As DataTable, dtFAC As DataTable)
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
        Dim TIME_OUT As String = dtTRANS.Rows(0)("TIME_OUT") & ""
        Dim WEIGHT As String = dtSUM.Rows(0)("WASTE_WEIGHT") & ""


        Dim base64TES As String = getIMG_BASE64_SIGN(DOC_NO_, 1, dtSIGN)
        Dim base64HOS As String = getIMG_BASE64_SIGN(DOC_NO_, 2, dtSIGN)
        Dim base64FAC As String = getIMG_BASE64_SIGN(DOC_NO_, 3, dtSIGN)


        Dim DOC_NO As String = Val(DOC_NO_).ToString("000000000")
        Dim fileDOCName As String = DOC_NAME_
        Dim toPath As String = Server.MapPath(".") & "\imgs\" & DOC_NO
        Dim toFileName As String = fileDOCName & ".png"
        If Directory.Exists(toPath) = False Then
            Directory.CreateDirectory(toPath)
        End If
        Dim bitMapImage As Bitmap = New System.Drawing.Bitmap(Server.MapPath(".") & "\imgs_master\template.png")
        Dim graphicImage As Graphics = Graphics.FromImage(bitMapImage)
        'Dim myFont1 As Font = New Font("Arial", 18, FontStyle.Regular)
        Dim myLine As Integer = 0
        Dim myLineDiff As Integer = -5
        Dim myLeft As Integer = 0

        Dim txtDOCNAME_NO = "ตช."

        Dim fontName As String = "AngsanaUPC"
        Dim myFont0 As Font = New Font("MS Reference Sans Serif", 28, FontStyle.Bold)
        Dim myFont1 As Font = New Font(fontName, 28, FontStyle.Bold)
        Dim myFont2 As Font = New Font(fontName, 20, FontStyle.Bold)
        Dim myFont3 As Font = New Font(fontName, 18, FontStyle.Bold)

        If fileDOCName = "doc011" Then myLeft = 245 : txtDOCNAME_NO = "ตช.01/1"
        If fileDOCName = "doc012" Then myLeft = 315 : txtDOCNAME_NO = "ตช.01/2"
        If fileDOCName = "doc02" Then myLeft = 120 : txtDOCNAME_NO = "ตช.02"
        If fileDOCName = "doc03" Then myLeft = 107 : txtDOCNAME_NO = "ตช.03"
        If fileDOCName = "doc04" Then myLeft = 145 : txtDOCNAME_NO = "ตช.04"
        If fileDOCName = "doc05" Then myLeft = 38 : txtDOCNAME_NO = "ตช.05"


        graphicImage.DrawString(DOC_NO, myFont1, SystemBrushes.WindowText, New Point(1660, -2 + myLineDiff)) ' ตช.01
        graphicImage.DrawString(txtDOCNAME_NO, myFont1, SystemBrushes.WindowText, New Point(1590, 30 + myLineDiff)) ' ตช.01
        graphicImage.DrawString(getDOC_NAME(fileDOCName), myFont0, SystemBrushes.WindowText, New Point(myLeft, 75)) ' ชื่อหัวเอกสาร

        myLine = 295 + myLineDiff
        graphicImage.DrawString(CAR_NO, myFont1, SystemBrushes.WindowText, New Point(150, myLine)) ' ทะเบียนรถ
        graphicImage.DrawString(DRIVER_NAME, myFont1, SystemBrushes.WindowText, New Point(635, myLine)) ' ชื่อพนักงานขับรถ
        graphicImage.DrawString(DRIVER_PHONE, myFont1, SystemBrushes.WindowText, New Point(1350, myLine)) ' เบอร์โทรพนักงานขับรถ
        'graphicImage.DrawImage()

        myLine = 370 + myLineDiff
        graphicImage.DrawString(WORKER_NAME_ALL, myFont2, SystemBrushes.WindowText, New Point(190, myLine)) ' ชื่อพนักงานเก็บขน

        myLine = 615 + myLineDiff
        graphicImage.DrawString(HOS_NAME, myFont3, SystemBrushes.WindowText, New Point(126, myLine)) ' ชื่อโรงพยาบาล

        myLine = 605 + myLineDiff
        graphicImage.DrawString(getDOC_DATE(dtTRANS), myFont1, SystemBrushes.WindowText, New Point(3, myLine)) ' วันที่เก็บขน
        graphicImage.DrawString(TIME_IN, myFont1, SystemBrushes.WindowText, New Point(575, myLine)) ' เวลาเข้า
        graphicImage.DrawString(TIME_OUT, myFont1, SystemBrushes.WindowText, New Point(745, myLine)) ' เวลาออก
        graphicImage.DrawString(WEIGHT, myFont1, SystemBrushes.WindowText, New Point(960, myLine)) ' ปริมาณมูลฝอย
        graphicImage.DrawString(HOS_EMP_NAME, myFont1, SystemBrushes.WindowText, New Point(1200, myLine)) ' ชื่อเจ้าหน้าที่โรงพยาบาล
        If base64HOS <> "" Then graphicImage.DrawImage(convertBASE64_TO_IMG(base64HOS), New Point(1590, myLine - 40)) ' ลายเซ็นเจ้าหน้าที่โรงพยาบาล

        myLine = 783 + myLineDiff
        graphicImage.DrawString(DRIVER_NAME, myFont1, SystemBrushes.WindowText, New Point(430, myLine)) ' ชื่อพนักงานขับรถ
        If base64TES <> "" Then graphicImage.DrawImage(convertBASE64_TO_IMG(base64TES), New Point(1395, myLine - 40)) ' ลายเซ็นพนักงานขับรถ

        myLine = 908 + myLineDiff
        graphicImage.DrawString(FAC_NAME, myFont1, SystemBrushes.WindowText, New Point(190, myLine)) ' โรงงานกำจัดมูลฝอย
        graphicImage.DrawString(FAC_ADDRESS, myFont3, SystemBrushes.WindowText, New Point(1015, myLine + 5 - myLineDiff)) ' ที่อยู่โรงงานกำจัดมูลฝอย

        myLine = 952 + myLineDiff
        graphicImage.DrawString(FAC_PHONE, myFont1, SystemBrushes.WindowText, New Point(265, myLine)) ' เบอร์โทรโรงงานกำจัดมูลฝอย
        graphicImage.DrawString(FAC_FAX, myFont1, SystemBrushes.WindowText, New Point(770, myLine)) ' เบอร์แฟกซ์โรงงานกำจัดมูลฝอย

        myLine = 980 '+ myLineDiff
        graphicImage.DrawString(WEIGHT, myFont0, SystemBrushes.WindowText, New Point(1265, myLine)) ' น้ำหนักมูลฝอย

        myLine = 1080 + myLineDiff
        graphicImage.DrawString(FAC_EMP_NAME, myFont1, SystemBrushes.WindowText, New Point(155, myLine)) ' ชื่อเจ้าหน้าที่โรงงานกำจัด
        If base64FAC <> "" Then graphicImage.DrawImage(convertBASE64_TO_IMG(base64FAC), New Point(760, myLine - 40)) ' ลายเซ็นเจ้าหน้าที่โรงงานกำจัด
        graphicImage.DrawString(getFAC_SIGN_DATE(dtSIGN), myFont1, SystemBrushes.WindowText, New Point(1350, myLine)) ' วันที่ลงลายเซ็น

        bitMapImage.Save(toPath & "\" & toFileName, ImageFormat.Png)
        graphicImage.Dispose()
        bitMapImage.Dispose()

    End Sub


    Private Function convertBASE64_TO_IMG(BASE64STRING As String) As Image
        Dim imageBytes As Byte() = Convert.FromBase64String(BASE64STRING)
        Dim ms As MemoryStream = New MemoryStream(imageBytes, 0, imageBytes.Length)
        ms.Write(imageBytes, 0, imageBytes.Length)
        Dim newImage As Image = Image.FromStream(ms, True)
        Dim fullSizeBitmap As System.Drawing.Bitmap = New System.Drawing.Bitmap(newImage, New System.Drawing.Size(newImage.Width, 100))
        newImage.Dispose()
        ms.Close()
        ms.Dispose()
        Return fullSizeBitmap
    End Function
    Private Function getIMG_BASE64_SIGN(DOC_NO As String, SEQ As String, dtSIGN As DataTable) As String
        Dim IMG_BASE64 As String = ""
        Dim PATH As String = ""
        For i = 0 To dtSIGN.Rows.Count - 1
            If dtSIGN.Rows(i)("SEQ") & "" = SEQ Then
                PATH = Utilities.local & "/local/storage/app/signature/" & DOC_NO & "/" & dtSIGN.Rows(i)("SIGN_IMAGE") & ""
                Exit For
            End If
        Next

        'If PATH <> "" Then IMG_BASE64 = "data:image/png;base64," & Utilities.READFILE(PATH)
        IMG_BASE64 = Utilities.READFILE(PATH)

        Return IMG_BASE64
    End Function
    Private Function getIMG_TEMPLATE(templateName As String) As Bitmap
        Dim bitMapImage As Bitmap = New System.Drawing.Bitmap(Server.MapPath(".") & "\imgs_master\" & templateName & ".png")
        Return bitMapImage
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
    Private Function getDOC_NAME(fileDocName As String) As String
        Dim DOC As String = fileDocName
        Dim DOC_NAME As String = "เอกสารกำกับการขนส่ง..."
        If DOC = "doc011" Then DOC_NAME = "เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.01/1 ต้นฉบับสำหรับโรงพยาบาล(สีฟ้า)"
        If DOC = "doc012" Then DOC_NAME = "เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.01/2 สำเนาส่งกลับโรงพยาบาล"
        If DOC = "doc02" Then DOC_NAME = "เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.02 สำหรับผู้ส่งมูลฝอยติดเชื้อเก็บเป็นหลักฐาน(สีเหลือง)"
        If DOC = "doc03" Then DOC_NAME = "เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.03 สำหรับผู้กำจัดมูลฝอยติดเชื้อเก็บเป็นหลักฐาน(สีชมพู)"
        If DOC = "doc04" Then DOC_NAME = "เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.04 ส่งองค์กรปกครองส่วนท้องถิ่นที่โรงพยาบาลตั้งอยู่"
        If DOC = "doc05" Then DOC_NAME = "เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.05 ส่งองค์กรปกครองส่วนท้องถิ่นที่สถานที่กำจัดมูลฝอยติดเชื้อตั้งอยู่"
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
                If WORKER_NAME_ALL <> "" Then WORKER_NAME_ALL &= ", "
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


End Class
