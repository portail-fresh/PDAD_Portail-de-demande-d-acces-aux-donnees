import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { getAdminListcompact } from "@/services/admin";
import { assignAdmin } from "@/services/cohorte";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  Modal,
  Button,
  message,
  Typography,
  Select,
  Divider,
  Form,
  Input,
} from "antd";
import { useEffect, useState } from "react";
import { useIntl } from "react-intl";

interface AssignProps {
  visible: boolean;
  onCancel: () => void;
  cohortId: number | null;
  assignedAdmins?: number[];
}

const { Title } = Typography;
const { Option } = Select;

const AssignModal: React.FC<AssignProps> = ({
  visible,
  onCancel,
  cohortId,
  assignedAdmins,
}) => {
  const queryClient = useQueryClient();
  const [form] = Form.useForm();
  const [userIds, setuserIds] = useState<number[]>([]);
  const intl = useIntl();

  const { data: listAdminData } = useQuery({
    queryKey: ["listadmin", { compact: true }],
    queryFn: () => getAdminListcompact({ compact: true }),
  });

  const { mutate, isPending } = useMutation({
    mutationFn: (data: any) => assignAdmin(data),
    onSuccess: (res) => {
      message.success(res?.message );
      queryClient.invalidateQueries({ queryKey: ["cohortes"] });
      queryClient.invalidateQueries({ queryKey: ["listadmin"] });
      queryClient.invalidateQueries({ queryKey: ["cohortDetails"] });
      form.resetFields();
      setuserIds([]);
      onCancel();
    },
    onError: (error: any) => {
      const errorMessage = error?.response?.data?.message 
      message.error(errorMessage);
    },
  });

  useEffect(() => {
    if (visible) {
      if (assignedAdmins && assignedAdmins.length > 0) {
        const ids = assignedAdmins.map((admin: any) => admin.id);
        setuserIds(ids);
      } else {
        setuserIds([]);
      }
    }

  }, [visible, assignedAdmins]);

  const handleAssign = async () => {
    form.validateFields()
      .then((values) => {
        mutate({
          userIds,
          cohortIds: cohortId ? [cohortId] : [],
          assignmentType: "admins-to-cohort",
          firstname: values.firstname || "",
          lastname: values.lastname || "",
          email: values.email || "",
        });
      })
      .catch(() => {
        message.error(intl.formatMessage({ id: 'error.champinvalide.caracterespeciaux' }));
      });
  };

  function handleClose() {
    form.resetFields();
    setuserIds([]);
    onCancel();
  }
  return (
    <Modal
      closable={true}
      open={visible}
      onCancel={handleClose}
      centered
      maskClosable={true}
      footer={null}
    >
      <Title level={2}> {intl.formatMessage({ id: 'AssignModal.title' })}</Title>

      <Form requiredMark={customizeRequiredMark} layout="vertical">
        <Form.Item label={intl.formatMessage({ id: 'AssignModal.select.label' })}>
          <Select
            mode="multiple"
            placeholder={intl.formatMessage({ id: 'AssignModal.select.placeholder' })}
            className="w-100"
            value={userIds}
            onChange={setuserIds}
            allowClear
            optionFilterProp="children"
          >
            {listAdminData?.map((admin: any) => (
              <Option key={admin.id} value={admin.id}>
                {admin.firstname} {admin.lastname}
              </Option>
            ))}
          </Select>
        </Form.Item>
      </Form>
      <Divider plain> {intl.formatMessage({ id: 'AssignModal.divider' })}</Divider>

      <Form form={form} layout="vertical" name="manualAdminForm">
        <Form.Item label={intl.formatMessage({ id: 'AssignModal.form.lastname.label' })} name="lastname" 
          rules={[
            {
              pattern: /^[A-Za-zÀ-ÖØ-öø-ÿ\s-]+$/,
              message: intl.formatMessage({ id: "updateProfile.form.noSpecialChars" }),
            },
            {
              pattern: /^(?=.{2,50}$)(?=(?:.*[A-Za-zÀ-ÖØ-öø-ÿ]){2,}).*$/,
              message: intl.formatMessage({ id: "updateProfile.form.lastname.length" })
            }
          ]}
        >
          <Input placeholder={intl.formatMessage({ id: 'AssignModal.form.lastname.placeholder' })} />
        </Form.Item>
        <Form.Item label={intl.formatMessage({ id: 'AssignModal.form.firstname.label' })} name="firstname"
          rules={[
            {
              pattern: /^[A-Za-zÀ-ÖØ-öø-ÿ\s-]+$/,
              message: intl.formatMessage({
                id: 'updateProfile.form.noSpecialChars',
              }),
            },
            {
              pattern: /^(?=.{2,50}$)(?=(?:.*[A-Za-zÀ-ÖØ-öø-ÿ]){2,}).*$/,
              message: intl.formatMessage({ id: "updateProfile.form.firstname.length" }),
            }
          ]}
        >
          <Input placeholder={intl.formatMessage({ id: 'AssignModal.form.firstname.placeholder' })} />
        </Form.Item>
        <Form.Item
        
          label={intl.formatMessage({ id: 'AssignModal.form.email.label' })}
          name="email"
          rules={[
            {
              type: "email",
              message: intl.formatMessage({ id: 'AssignModal.form.email.invalid' })
            }
          ]}
        >
          <Input placeholder={intl.formatMessage({ id: 'AssignModal.form.email.placeholder' })} />
        </Form.Item>
      </Form>

      <div className="d-flex justify-content-center gap-2 mt-3">
        <Button onClick={handleClose}>{intl.formatMessage({ id: 'AssignModal.button.cancel' })}</Button>
        <Button
          type="primary"
          onClick={handleAssign}
          loading={isPending}
        >
          {intl.formatMessage({ id: 'AssignModal.button.assign' })}
        </Button>
      </div>
    </Modal>
  );
};

export default AssignModal;
