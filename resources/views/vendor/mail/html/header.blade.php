@props(['url'])
<tr>
<td class="header">
<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center">
<tr>
<td valign="middle" style="padding-right: 10px;">
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="32" height="32" style="background-color: #2563eb; border-radius: 8px; width: 32px; height: 32px;">
<tr>
<td align="center" valign="middle" width="32" height="32" style="width: 32px; height: 32px; color: #ffffff; font-family: Arial, Helvetica, sans-serif; font-size: 16px; font-weight: 700; line-height: 32px; text-align: center;">R</td>
</tr>
</table>
</td>
<td valign="middle">
<a href="{{ $url }}" style="text-decoration: none;">
<span class="header-wordmark">{{ $slot }}</span>
</a>
</td>
</tr>
</table>
</td>
</tr>
