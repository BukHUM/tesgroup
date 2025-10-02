Imports System.Data

Partial Class REPORTS_EMP_RATE_EMP_RATE
    Inherits System.Web.UI.Page
    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        Dim strINTERNAL As String = Utilities.STR_INTERNAL
        If HttpContext.Current.Request.Url.ToString.IndexOf(strINTERNAL) = -1 And HttpContext.Current.Request.Url.ToString.IndexOf("localhost") = -1 Then
            'Session.Clear()
            'Response.Redirect(Utilities.STR_EXTERNAL)
        End If

        If Not IsPostBack Then
            Dim FDATE As String = Request.QueryString("f") & ""
            Dim TDATE As String = Request.QueryString("t") & ""
            Dim EMP_ID As String = Request.QueryString("e") & ""
            Dim ZONE As String = Request.QueryString("z") & ""

            FDATE = Session("FDATE") & ""
            TDATE = Session("TDATE") & ""
            EMP_ID = Session("EMP_ID") & ""
            ZONE = Session("ZONE") & ""

            If FDATE.Trim = "" Then Exit Sub
            If TDATE.Trim = "" Then Exit Sub

            LOAD_DATA(FDATE, TDATE, EMP_ID, ZONE)
        End If
    End Sub

    Private Sub LOAD_DATA(FDATE As String, TDATE As String, EMP_ID As String, ZONE As String)
        Dim SQL As String = ""
        Dim SQL_DETAIL As String = ""
        Dim SQL_MAN_DAY As String = ""
        Dim PATH As String = ""

        PATH = Server.MapPath(".") & "\SQL.txt"
        SQL = Utilities.READFILE(PATH)
        PATH = Server.MapPath(".") & "\SQL_DETAIL.txt"
        SQL_DETAIL = Utilities.READFILE(PATH)
        SQL_DETAIL = SQL_DETAIL.Replace("@FDATE", FDATE)
        SQL_DETAIL = SQL_DETAIL.Replace("@TDATE", TDATE)
        If EMP_ID <> "" Then
            SQL_DETAIL = SQL_DETAIL.Replace("--whereEMP", "where")
            SQL_DETAIL = SQL_DETAIL.Replace("@EMP_ID", EMP_ID)
        End If
        SQL = SQL.Replace("@SQL_DETAIL", SQL_DETAIL)

        PATH = Server.MapPath(".") & "\SQL_MAN_DAY.txt"
        SQL_MAN_DAY = Utilities.READFILE(PATH)
        SQL_MAN_DAY = SQL_MAN_DAY.Replace("@FDATE", FDATE)
        SQL_MAN_DAY = SQL_MAN_DAY.Replace("@TDATE", TDATE)
        SQL = SQL.Replace("@SQL_MAN_DAY", SQL_MAN_DAY)

        If ZONE <> "" Then SQL = SQL.Replace("--whereZONE_sum", "where a.zone_id = '" & ZONE & "'")

        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        dt = Utilities.ADD_COLUMN_NO(dt)
        Dim r As Double = 0
        r = dt.Rows.Count
        dt.Rows.Add()
        dt.Rows(r)("WASTE_WEIGHT") = 0
        dt.Rows(r)("TON400") = 0
        dt.Rows(r)("TON350") = 0
        dt.Rows(r)("TON575") = 0
        dt.Rows(r)("TON525") = 0
        dt.Rows(r)("TON750") = 0
        dt.Rows(r)("TOTAL_TON") = 0
        dt.Rows(r)("TOTAL_AMNT") = 0
        For i = 0 To r - 1
            dt.Rows(r)("WASTE_WEIGHT") += dt.Rows(i)("WASTE_WEIGHT")
            dt.Rows(r)("TON400") += dt.Rows(i)("TON400")
            dt.Rows(r)("TON350") += dt.Rows(i)("TON350")
            dt.Rows(r)("TON575") += dt.Rows(i)("TON575")
            dt.Rows(r)("TON525") += dt.Rows(i)("TON525")
            dt.Rows(r)("TON750") += dt.Rows(i)("TON750")
            dt.Rows(r)("TOTAL_TON") += dt.Rows(i)("TOTAL_TON")
            dt.Rows(r)("TOTAL_AMNT") += chkNumber(dt.Rows(i)("TOTAL_AMNT") & "")
        Next
        gv1.DataSource = dt
        gv1.DataBind()
        For c = 0 To gv1.HeaderRow.Cells.Count - 1
            gv1.HeaderRow.Cells(c).Text = gv1.HeaderRow.Cells(c).Text.Replace("\n", "<br/>")
        Next

    End Sub

    Private Function chkNumber(data As String) As Double
        If data = "" Then data = "0"
        Return data
    End Function


    Protected Sub gv1_RowDataBound(sender As Object, e As GridViewRowEventArgs) Handles gv1.RowDataBound
        If e.Row.RowIndex >= 0 Then
            If e.Row.Cells(0).Text.Replace("&nbsp;", "").Trim <> "" Then
                Dim FDATE As String = Session("FDATE") & ""
                Dim TDATE As String = Session("TDATE") & ""
                e.Row.CssClass = "row-act"
                e.Row.Attributes.Add("onclick", "openSubReport('EMP_RATE_SUB.aspx?f=" & FDATE & "&t=" & TDATE & "&e=" & e.Row.Cells(1).Text & "&z=" & e.Row.Cells(4).Text.Replace("&nbsp;", "") & "');")
            End If
        End If
    End Sub
End Class
