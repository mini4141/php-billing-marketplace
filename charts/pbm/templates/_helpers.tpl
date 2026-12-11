{{- define "pbm.secretName" -}}{{ .Values.secrets.existingSecret | default "pbm-secrets" }}{{- end -}}

{{- define "pbm.image" -}}{{ .root.Values.image.registry }}/{{ .name }}:{{ .root.Values.image.tag }}{{- end -}}

{{- define "pbm.secretEnv" -}}
- name: {{ .key }}
  valueFrom:
    secretKeyRef: { name: {{ include "pbm.secretName" .root }}, key: {{ .key }} }
{{- end -}}

{{/* Environment shared by the PHP apps. RABBITMQ_URL is built from the two variables defined before it. */}}
{{- define "pbm.phpEnv" -}}
{{- range list "APP_SECRET" "DB_HOST" "DB_USER" "DB_PASSWORD" "DB_SSL" "REDIS_URL" "RABBITMQ_USER" "RABBITMQ_PASSWORD" "CLICKHOUSE_USER" "CLICKHOUSE_PASSWORD" "WEBHOOK_SECRET" }}
{{ include "pbm.secretEnv" (dict "root" $ "key" .) }}
{{- end }}
- { name: DB_PORT, value: "3306" }
- { name: RABBITMQ_URL, value: "amqp://$(RABBITMQ_USER):$(RABBITMQ_PASSWORD)@rabbitmq:5672/" }
- { name: CLICKHOUSE_URL, value: "http://clickhouse:8123" }
- { name: KEYCLOAK_INTERNAL_URL, value: "http://keycloak:8080/realms/marketplace" }
- { name: KEYCLOAK_PUBLIC_URL, value: "{{ .Values.keycloak.publicUrl }}/realms/marketplace" }
- { name: KEYCLOAK_JWKS_URL, value: "http://keycloak:8080/realms/marketplace/protocol/openid-connect/certs" }
- { name: OIDC_CLIENT_ID, value: marketplace-web }
{{- end -}}

{{- define "pbm.pullSecrets" -}}
{{- if .Values.imagePullSecret }}
imagePullSecrets: [{ name: {{ .Values.imagePullSecret }} }]
{{- end }}
{{- end -}}

{{/* A simple Service. args: root name port targetPort public */}}
{{- define "pbm.service" -}}
apiVersion: v1
kind: Service
metadata:
  name: {{ .name }}
  labels: { app: {{ .name }} }
spec:
  type: {{ if .public }}{{ .root.Values.publicServiceType }}{{ else }}ClusterIP{{ end }}
  selector: { app: {{ .name }} }
  ports:
    - { name: http, port: {{ .port }}, targetPort: {{ .targetPort | default .port }} }
{{- end -}}
