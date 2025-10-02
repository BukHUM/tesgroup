Imports System.Data
Partial Class REPORTS_TANK_POS_BY_NAME_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()
        Dim PATH As String = Server.MapPath(".") & "\SQL.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        SQL = REPL_PARAMS(SQL)
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        dt = Utilities.ADD_COLUMN_NO(dt)
        gv1.DataSource = dt
        gv1.DataBind()
    End Sub


    Private Function REPL_PARAMS(SQL As String) As String
        Dim DOCNO As String = Request.QueryString("no") & ""
        If DOCNO = "" Then DOCNO = Request.QueryString("doc") & ""
        Dim FDATE As String = Request.QueryString("fd") & ""
        Dim TDATE As String = Request.QueryString("td") & ""
        Dim HOSID As String = Request.QueryString("hs") & ""
        Dim FACID As String = Request.QueryString("fc") & ""
        Dim DVID As String = Request.QueryString("dv") & ""
        Dim WKID As String = Request.QueryString("wk") & ""
        Dim ZONEID As String = Request.QueryString("zn") & ""
        Dim CARID As String = Request.QueryString("cr") & ""


        'If FDATE <> "" Then SQL = SQL.Replace("--@docdate", "").Replace("@FDATE", FDATE).Replace("@TDATE", TDATE) : lblWHERE.Text &= "ระหว่างวันที่ " & ClassREPORT.conDATE(FDATE) & " ถึงวันที่ " & ClassREPORT.conDATE(TDATE) & " "
        'If DOCNO <> "" Then SQL = SQL.Replace("--@docno", "").Replace("@docno", DOCNO) : lblWHERE.Text &= " ตามเลขที่บันทึก " & DOCNO
        'If HOSID <> "" Then SQL = SQL.Replace("--@hosid", "").Replace("@hosid", HOSID) : lblWHERE.Text &= " ตามโรงพยาบาล "
        'If ZONEID <> "" Then SQL = SQL.Replace("--@zoneid", "").Replace("@zoneid", ZONEID) : lblWHERE.Text &= " ตามสาย " & ZONEID
        'If FACID <> "" Then SQL = SQL.Replace("--@facid", "").Replace("@facid", FACID) : lblWHERE.Text &= " ตามศูยน์กำจัดมูลฝอย " & ClassREPORT.findFAC(FACID)
        'If DVID <> "" Then SQL = SQL.Replace("--@dvid", "").Replace("@dvid", DVID) : lblWHERE.Text &= " ตามพนักงานขับรถ " & ClassREPORT.findUSER(DVID)
        'If WKID <> "" Then SQL = SQL.Replace("--@wkid", "").Replace("@wkid", WKID) : lblWHERE.Text &= " ตามพนักงานเก็บขน " & ClassREPORT.findUSER(WKID)

        Dim FOUND As Byte = 0
        lblWHERE.Text = "แสดงรายการตาม"
        pnTxtWhere.Visible = False

        If ZONEID <> "" Then
            lblWHERE.Text &= "สาย " & ZONEID
            If FOUND > 0 Then
                SQL = SQL.Replace("--@zoneid", "and a.onsite = '" & ZONEID & "' ") : FOUND += 1
            Else
                SQL = SQL.Replace("--@zoneid", "a.onsite = '" & ZONEID & "' ") : FOUND += 1
            End If
        End If
        If FACID <> "" Then
            lblWHERE.Text &= " " & FACID
            If FOUND > 0 Then
                SQL = SQL.Replace("--@facid", "and a.dt_group = 'fac' and a.group_id = " & FACID & " ") : FOUND += 1
            Else
                SQL = SQL.Replace("--@facid", "a.dt_group = 'fac' and a.group_id = " & FACID & " ") : FOUND += 1
            End If
        End If        
        If HOSID <> "" Then
            lblWHERE.Text &= " " & HOSID
            If FOUND > 0 Then
                SQL = SQL.Replace("--@hosid", "and a.dt_group = 'hos' and a.group_id = " & HOSID & " ") : FOUND += 1
            Else
                SQL = SQL.Replace("--@hosid", "a.dt_group = 'hos' and a.group_id = " & HOSID & " ") : FOUND += 1
            End If
        End If

        If CARID <> "" Then
            lblWHERE.Text &= "ทะเบียนรถ " & ClassREPORT.findCAR(CARID)
            If FOUND > 0 Then
                SQL = SQL.Replace("--@hosid", "and a.dt_group = 'car' and a.group_id = " & CARID & " ") : FOUND += 1
            Else
                SQL = SQL.Replace("--@hosid", "a.dt_group = 'car' and a.group_id = " & CARID & " ") : FOUND += 1
            End If
        End If

        If FOUND > 0 Then SQL = SQL.Replace("--@where", "where ")
        'MsgBox(SQL)
        Return SQL
    End Function


    Protected Sub gv1_RowDataBound(sender As Object, e As GridViewRowEventArgs) Handles gv1.RowDataBound
        e.Row.Attributes.Add("onclick", "openSubReport('?dt=" & e.Row.Cells(6).Text & "&id=" & e.Row.Cells(7).Text & "&txt=" & e.Row.Cells(3).Text & "&zn=" & e.Row.Cells(1).Text & "');")
    End Sub
End Class
