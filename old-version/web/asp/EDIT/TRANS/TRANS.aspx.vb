Imports System.Data

Partial Class EDIT_TRANS_TRANS
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            txtDOC.Text = ""
            txtDATE.Text = ""
            txtHOS.Text = ""
            txtDRIVER.Text = ""
            gv1.DataSource = Nothing
            gv1.DataBind()

            Dim DOC As String = Session("TRANS_DOC") & ""
            If DOC = "" Then Exit Sub
            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()
        Dim DOC As String = Val(Session("TRANS_DOC") & "")
        If DOC = "0" Then Exit Sub

        Dim PATH As String = Server.MapPath(".") & "\SQL_TRANS.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        SQL = SQL.Replace("@ID", DOC)
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        If IsNothing(dt) Then Exit Sub
        If dt.Rows.Count > 0 Then
            txtDOC.Text = Val(dt.Rows(0)("ID") & "").ToString("000000000")
            txtDATE.Text = dt.Rows(0)("DOC_DATE1") & ""
            txtHOS.Text = dt.Rows(0)("HOSPITAL_NAME") & ""
            txtDRIVER.Text = dt.Rows(0)("DRIVER_NAME") & ""

            PATH = Server.MapPath(".") & "\SQL_DETAIL.txt"
            SQL = Utilities.READFILE(PATH)
            SQL = SQL.Replace("@ID", DOC)
            Dim dtDTL As DataTable = Utilities.CONNECTDATABASE(SQL)
            gv1.DataSource = dtDTL
            gv1.DataBind()
        End If
    End Sub

    Protected Sub txtWASTE_WEIGHT_TextChanged(sender As Object, e As EventArgs)
        Dim txt As TextBox = sender
        Dim INDX As Integer = Val(txt.ClientID.Replace("gv1_txtWASTE_WEIGHT_", ""))
        Dim TANK_WEIGHT As Double = gv1.Rows(INDX).Cells(3).Text
        gv1.Rows(INDX).Cells(5).Text = (CDbl("0" & txt.Text) + TANK_WEIGHT).ToString("0.00")
        If CDbl(txt.Text) = CDbl(gv1.Rows(INDX).Cells(6).Text) Then
            txt.CssClass = "text-right gv1TextBox"
        Else
            txt.CssClass = "text-right gv1TextBox red"
        End If

        hidCount.Value = ""
        Dim countEDIT As Integer = 0
        Dim i As Integer = 0
        For i = 0 To gv1.Rows.Count - 1
            Dim txt1 As TextBox = gv1.Rows(i).FindControl("txtWASTE_WEIGHT")
            TANK_WEIGHT = gv1.Rows(i).Cells(3).Text
            If CDbl(txt1.Text) <> CDbl(gv1.Rows(i).Cells(6).Text) Then
                countEDIT += 1
            End If
        Next
        If countEDIT > 0 Then hidCount.Value = countEDIT
        lnkSAVE.Text = "ยืนยัน (บันทึก " & countEDIT & " รายการ)"
    End Sub

    Protected Sub lnkCANCEL_Click(sender As Object, e As EventArgs) Handles lnkCANCEL.Click
        LOAD_DATA()
    End Sub

    Protected Sub lnkSAVE_Click(sender As Object, e As EventArgs) Handles lnkSAVE.Click
        If hidCount.Value = "" Then Exit Sub

        Dim USERID As String = Session("TRANS_UID") & ""
        Dim CONN As SqlClient.SqlConnection = Utilities.CONN()
        CONN.Open()

        Dim cm As New SqlClient.SqlCommand
        Dim tn As SqlClient.SqlTransaction
        tn = CONN.BeginTransaction(IsolationLevel.ReadCommitted)
        cm.Connection = CONN
        cm.Transaction = tn

        Dim i As Integer = 0
        Try
            For i = 0 To gv1.Rows.Count - 1
                Dim txt1 As TextBox = gv1.Rows(i).FindControl("txtWASTE_WEIGHT")
                Dim TANK_WEIGHT As Double = gv1.Rows(i).Cells(3).Text
                If CDbl(txt1.Text) <> CDbl(gv1.Rows(i).Cells(6).Text) Then

                    Dim DTL_ID As Long = CDbl(gv1.Rows(i).Cells(0).Text)
                    Dim WASTE_WEIGHT As Double = txt1.Text
                    Dim TANK_WASTE_WEIGHT As Double = CDbl(gv1.Rows(i).Cells(5).Text)

                    Dim PATH As String = Server.MapPath(".") & "\SQL_INSERT.txt"
                    Dim SQL As String = Utilities.READFILE(PATH)
                    SQL = SQL.Replace("@ID", DTL_ID)
                    SQL = SQL.Replace("@ID", DTL_ID)
                    SQL = SQL.Replace("@WASTE_WEIGHT", WASTE_WEIGHT)
                    SQL = SQL.Replace("@TANK_WASTE_WEIGHT", TANK_WASTE_WEIGHT)
                    SQL = SQL.Replace("@USERID", USERID)
                    cm.CommandText = SQL
                    cm.ExecuteNonQuery()
                End If
            Next
            tn.Commit()
            Utilities.JSscript(Page, "fn_alert_save", "alert('บันทึกเสร็จเรียบร้อยแล้ว.')")
            LOAD_DATA()
        Catch ex As Exception
            tn.Rollback()
            Utilities.JSscript(Page, "fn_alert_save", "alert('การบันทึกผิดพลาด!!! " & ex.Message & "')")
        End Try

        tn.Dispose()
        CONN.Close()
        CONN.Dispose()
        CONN = Nothing
    End Sub
End Class
